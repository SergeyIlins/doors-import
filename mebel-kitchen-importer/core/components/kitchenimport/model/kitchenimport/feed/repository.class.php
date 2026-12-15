<?php
/**
 * Database repository for Mebel staging. Writes only to kitchenimport_ tables.
 */
class KitchenImportRepository
{
    private $modx;
    private $prefix;

    public function __construct(modX $modx)
    {
        $this->modx = $modx;
        $prefix = (string)$modx->getOption('table_prefix', null, 'modx_');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $prefix)) {
            throw new RuntimeException('Unsafe MODX table prefix.');
        }
        $this->prefix = $prefix . 'kitchenimport_';
    }

    private function table($name)
    {
        if (!preg_match('/^[a-z_]+$/', $name)) {
            throw new InvalidArgumentException('Invalid staging table name.');
        }
        $tick = chr(96);
        return $tick . $this->prefix . $name . $tick;
    }

    public function installSchema()
    {
        $schemas = array(
            'runs' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, feed_url VARCHAR(500) NOT NULL, feed_sha256 CHAR(64) NOT NULL, status VARCHAR(20) NOT NULL, message TEXT NULL, stats_json MEDIUMTEXT NULL, started_at DATETIME NOT NULL, finished_at DATETIME NULL, PRIMARY KEY (id), KEY status_started (status,started_at)",
            'categories' => "external_id BIGINT NOT NULL, parent_id BIGINT NULL, title VARCHAR(255) NOT NULL DEFAULT '', position INT NULL, pictures_json MEDIUMTEXT NULL, raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id), KEY parent_id (parent_id)",
            'color_groups' => "external_id BIGINT NOT NULL, title VARCHAR(255) NOT NULL DEFAULT '', position INT NULL, raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id)",
            'colors' => "external_id BIGINT NOT NULL, color_group_id BIGINT NULL, title VARCHAR(255) NOT NULL DEFAULT '', picture TEXT NULL, position INT NULL, raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id), KEY color_group_id (color_group_id)",
            'trademarks' => "external_id BIGINT NOT NULL, title VARCHAR(255) NOT NULL DEFAULT '', picture TEXT NULL, raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id)",
            'properties' => "external_id BIGINT NOT NULL, title VARCHAR(255) NOT NULL DEFAULT '', is_accessory TINYINT(1) NOT NULL DEFAULT 0, is_color TINYINT(1) NOT NULL DEFAULT 0, position INT NULL, raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id)",
            'property_values' => "external_id BIGINT NOT NULL, property_id BIGINT NOT NULL, color_id BIGINT NULL, title VARCHAR(500) NOT NULL DEFAULT '', raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id), KEY property_id (property_id), KEY color_id (color_id)",
            'attributes' => "external_id BIGINT NOT NULL, title VARCHAR(255) NOT NULL DEFAULT '', position INT NULL, raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id)",
            'attribute_values' => "external_id BIGINT NOT NULL, attribute_id BIGINT NOT NULL, title VARCHAR(500) NOT NULL DEFAULT '', position INT NULL, raw_json MEDIUMTEXT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (external_id), KEY attribute_id (attribute_id)",
            'products' => "external_id BIGINT NOT NULL, category_id BIGINT NULL, color_id BIGINT NULL, trademark_id BIGINT NULL, option_to BIGINT NULL, title VARCHAR(500) NOT NULL DEFAULT '', url TEXT NULL, vendor_code VARCHAR(191) NULL, is_hit TINYINT(1) NOT NULL DEFAULT 0, is_module TINYINT(1) NOT NULL DEFAULT 0, position INT NULL, price DECIMAL(15,2) NULL, price_dealer DECIMAL(15,2) NULL, discount DECIMAL(8,3) NULL, discount_dealer DECIMAL(8,3) NULL, label VARCHAR(191) NULL, pictures_json MEDIUMTEXT NULL, properties_json MEDIUMTEXT NULL, attributes_json MEDIUMTEXT NULL, modules_json MEDIUMTEXT NULL, categories_json MEDIUMTEXT NULL, analogs_json MEDIUMTEXT NULL, raw_json LONGTEXT NOT NULL, payload_hash CHAR(64) NOT NULL, local_resource_id INT NULL, last_seen_run_id BIGINT UNSIGNED NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (external_id), KEY vendor_code (vendor_code), KEY option_to (option_to), KEY is_module_active (is_module,is_active), KEY local_resource_id (local_resource_id)",
            'product_modules' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, product_external_id BIGINT NOT NULL, module_external_id BIGINT NOT NULL, quantity DECIMAL(12,3) NULL, position INT NULL, PRIMARY KEY (id), KEY product_module (product_external_id,module_external_id), KEY module_external_id (module_external_id)",
            'product_categories' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, product_external_id BIGINT NOT NULL, category_external_id BIGINT NOT NULL, position INT NULL, source_kind VARCHAR(20) NOT NULL DEFAULT 'categories', PRIMARY KEY (id), KEY product_category (product_external_id,category_external_id), KEY category_external_id (category_external_id)",
            'product_properties' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, product_external_id BIGINT NOT NULL, property_id BIGINT NOT NULL, value_id BIGINT NOT NULL, PRIMARY KEY (id), KEY product_external_id (product_external_id), KEY property_value (property_id,value_id)",
            'product_attributes' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, product_external_id BIGINT NOT NULL, attribute_id BIGINT NOT NULL, value_id BIGINT NOT NULL, PRIMARY KEY (id), KEY product_external_id (product_external_id), KEY attribute_value (attribute_id,value_id)",
            'product_analogs' => "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, product_external_id BIGINT NOT NULL, analog_external_id BIGINT NOT NULL, position INT NULL, PRIMARY KEY (id), KEY product_external_id (product_external_id), KEY analog_external_id (analog_external_id)"
        );

        foreach ($schemas as $name => $definition) {
            $sql = 'CREATE TABLE IF NOT EXISTS ' . $this->table($name) . ' (' . $definition . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
            if ($this->modx->exec($sql) === false) {
                return false;
            }
        }
        return true;
    }

    private function execute($sql, array $params = array())
    {
        $stmt = $this->modx->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Database prepare failed.');
        }
        if (!$stmt->execute($params)) {
            $info = $stmt->errorInfo();
            throw new RuntimeException('Database execute failed: ' . (isset($info[2]) ? $info[2] : 'unknown error'));
        }
        return $stmt;
    }

    private function json($value)
    {
        $result = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($result === false) {
            throw new RuntimeException('JSON encode failed: ' . json_last_error_msg());
        }
        return $result;
    }

    private function upsertRows($tableName, array $rows, array $columns)
    {
        if (!$rows) { return; }
        $fields = implode(',', $columns);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $updates = array();
        foreach ($columns as $column) {
            if ($column !== 'external_id') { $updates[] = $column . '=VALUES(' . $column . ')'; }
        }
        $sql = 'INSERT INTO ' . $this->table($tableName) . ' (' . $fields . ') VALUES (' . $placeholders . ') ON DUPLICATE KEY UPDATE ' . implode(',', $updates);
        foreach ($rows as $row) {
            $values = array();
            foreach ($columns as $column) { $values[] = array_key_exists($column, $row) ? $row[$column] : null; }
            $this->execute($sql, $values);
        }
    }

    public function createRun($url, $hash, array $stats)
    {
        $this->execute(
            'INSERT INTO ' . $this->table('runs') . ' (feed_url,feed_sha256,status,stats_json,started_at) VALUES (?,?,?,?,NOW())',
            array($url, $hash, 'running', $this->json($stats))
        );
        $stmt = $this->modx->query('SELECT LAST_INSERT_ID() AS id');
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        if (!$row || empty($row['id'])) { throw new RuntimeException('Could not read the new feed run ID.'); }
        return (int)$row['id'];
    }

    public function finishRun($runId, $status, $message, array $stats = array())
    {
        $this->execute(
            'UPDATE ' . $this->table('runs') . ' SET status=?,message=?,stats_json=?,finished_at=NOW() WHERE id=?',
            array($status, $message, $this->json($stats), (int)$runId)
        );
    }

    public function storeSnapshot(array $feed, $runId)
    {
        if ($this->modx->exec('START TRANSACTION') === false) {
            throw new RuntimeException('Could not start staging transaction.');
        }
        try {
            foreach (array('categories','color_groups','colors','trademarks','properties','property_values','attributes','attribute_values','products') as $name) {
                $this->modx->exec('UPDATE ' . $this->table($name) . ' SET is_active=0');
            }
            foreach (array('product_modules','product_categories','product_properties','product_attributes','product_analogs') as $name) {
                $this->modx->exec('DELETE FROM ' . $this->table($name));
            }

            $rows = array();
            foreach ($feed['categories'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'parent_id'=>isset($x['parent_id'])?$x['parent_id']:null,
                    'title'=>isset($x['title'])?$x['title']:'','position'=>isset($x['position'])?$x['position']:null,
                    'pictures_json'=>$this->json(isset($x['pictures'])?$x['pictures']:array()),'raw_json'=>$this->json($x),
                    'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('categories',$rows,array('external_id','parent_id','title','position','pictures_json','raw_json','last_seen_run_id','is_active'));

            $rows = array();
            foreach ($feed['color_groups'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'title'=>isset($x['title'])?$x['title']:'',
                    'position'=>isset($x['position'])?$x['position']:null,'raw_json'=>$this->json($x),'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('color_groups',$rows,array('external_id','title','position','raw_json','last_seen_run_id','is_active'));

            $rows = array();
            foreach ($feed['colors'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'color_group_id'=>isset($x['color_group_id'])?$x['color_group_id']:null,
                    'title'=>isset($x['title'])?$x['title']:'','picture'=>isset($x['picture'])?$x['picture']:null,
                    'position'=>isset($x['position'])?$x['position']:null,'raw_json'=>$this->json($x),'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('colors',$rows,array('external_id','color_group_id','title','picture','position','raw_json','last_seen_run_id','is_active'));

            $rows = array();
            foreach ($feed['trademarks'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'title'=>isset($x['title'])?$x['title']:'',
                    'picture'=>isset($x['picture'])?$x['picture']:null,'raw_json'=>$this->json($x),'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('trademarks',$rows,array('external_id','title','picture','raw_json','last_seen_run_id','is_active'));

            $rows = array();
            foreach ($feed['properties'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'title'=>isset($x['title'])?$x['title']:'',
                    'is_accessory'=>!empty($x['is_accessory'])?1:0,'is_color'=>!empty($x['is_color'])?1:0,
                    'position'=>isset($x['position'])?$x['position']:null,'raw_json'=>$this->json($x),'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('properties',$rows,array('external_id','title','is_accessory','is_color','position','raw_json','last_seen_run_id','is_active'));

            $rows = array();
            foreach ($feed['property_values'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'property_id'=>(int)$x['property_id'],
                    'color_id'=>isset($x['color_id'])?$x['color_id']:null,'title'=>isset($x['title'])?$x['title']:'',
                    'raw_json'=>$this->json($x),'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('property_values',$rows,array('external_id','property_id','color_id','title','raw_json','last_seen_run_id','is_active'));

            $rows = array();
            foreach ($feed['attributes'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'title'=>isset($x['title'])?$x['title']:'',
                    'position'=>isset($x['position'])?$x['position']:null,'raw_json'=>$this->json($x),'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('attributes',$rows,array('external_id','title','position','raw_json','last_seen_run_id','is_active'));

            $rows = array();
            foreach ($feed['attribute_values'] as $x) {
                $rows[] = array('external_id'=>(int)$x['id'],'attribute_id'=>(int)$x['attribute_id'],
                    'title'=>isset($x['title'])?$x['title']:'','position'=>isset($x['position'])?$x['position']:null,
                    'raw_json'=>$this->json($x),'last_seen_run_id'=>$runId,'is_active'=>1);
            }
            $this->upsertRows('attribute_values',$rows,array('external_id','attribute_id','title','position','raw_json','last_seen_run_id','is_active'));

            $columns = array('external_id','category_id','color_id','trademark_id','option_to','title','url','vendor_code',
                'is_hit','is_module','position','price','price_dealer','discount','discount_dealer','label','pictures_json',
                'properties_json','attributes_json','modules_json','categories_json','analogs_json','raw_json','payload_hash',
                'last_seen_run_id','is_active','created_at','updated_at');
            $updates = array();
            foreach ($columns as $column) {
                if (!in_array($column,array('external_id','created_at'),true)) { $updates[]=$column.'=VALUES('.$column.')'; }
            }
            $productSql = 'INSERT INTO '.$this->table('products').' ('.implode(',',$columns).') VALUES ('.
                implode(',',array_fill(0,count($columns),'?')).') ON DUPLICATE KEY UPDATE '.implode(',',$updates);
            $productStmt = $this->modx->prepare($productSql);

            foreach ($feed['products'] as $p) {
                $id = (int)$p['id'];
                $modules = isset($p['modules']) && is_array($p['modules']) ? $p['modules'] : array();
                $categories = isset($p['categories']) && is_array($p['categories']) ? $p['categories'] : array();
                $properties = isset($p['properties']) && is_array($p['properties']) ? $p['properties'] : array();
                $attributes = isset($p['attributes']) && is_array($p['attributes']) ? $p['attributes'] : array();
                $analogs = isset($p['analogs']) && is_array($p['analogs']) ? $p['analogs'] : array();
                $raw = $this->json($p);
                $values = array(
                    $id,isset($p['category_id'])?$p['category_id']:null,isset($p['color_id'])?$p['color_id']:null,
                    isset($p['trademark_id'])?$p['trademark_id']:null,isset($p['option_to'])?$p['option_to']:null,
                    isset($p['title'])?$p['title']:'',isset($p['url'])?$p['url']:null,isset($p['vendor_code'])?$p['vendor_code']:null,
                    !empty($p['is_hit'])?1:0,!empty($p['is_module'])?1:0,isset($p['position'])?$p['position']:null,
                    isset($p['price'])?$p['price']:null,isset($p['price_dealer'])?$p['price_dealer']:null,
                    isset($p['discount'])?$p['discount']:null,isset($p['discount_dealer'])?$p['discount_dealer']:null,
                    isset($p['label'])?$p['label']:null,$this->json(isset($p['pictures'])?$p['pictures']:array()),
                    $this->json($properties),$this->json($attributes),$this->json($modules),$this->json($categories),
                    $this->json($analogs),$raw,hash('sha256',$raw),$runId,1,date('Y-m-d H:i:s'),date('Y-m-d H:i:s')
                );
                if (!$productStmt->execute($values)) {
                    $info=$productStmt->errorInfo();
                    throw new RuntimeException('Product upsert failed for ID '.$id.': '.(isset($info[2])?$info[2]:'unknown'));
                }

                foreach ($modules as $m) {
                    $this->execute('INSERT INTO '.$this->table('product_modules').' (product_external_id,module_external_id,quantity,position) VALUES (?,?,?,?)',
                        array($id,(int)$m['id'],isset($m['quantity'])?$m['quantity']:null,isset($m['position'])?$m['position']:null));
                }

                if (!empty($p['category_id'])) {
                    $this->execute('INSERT INTO '.$this->table('product_categories').' (product_external_id,category_external_id,position,source_kind) VALUES (?,?,?,?)',
                        array($id,(int)$p['category_id'],isset($p['position'])?$p['position']:null,'primary'));
                }
                foreach ($categories as $c) {
                    if (is_array($c) && isset($c['id'])) {
                        $this->execute('INSERT INTO '.$this->table('product_categories').' (product_external_id,category_external_id,position,source_kind) VALUES (?,?,?,?)',
                            array($id,(int)$c['id'],isset($c['position'])?$c['position']:null,'additional'));
                    }
                }
                foreach ($properties as $x) {
                    if (is_array($x) && isset($x['id'],$x['value_id'])) {
                        $this->execute('INSERT INTO '.$this->table('product_properties').' (product_external_id,property_id,value_id) VALUES (?,?,?)',
                            array($id,(int)$x['id'],(int)$x['value_id']));
                    }
                }
                foreach ($attributes as $x) {
                    if (is_array($x) && isset($x['id'],$x['value_id'])) {
                        $this->execute('INSERT INTO '.$this->table('product_attributes').' (product_external_id,attribute_id,value_id) VALUES (?,?,?)',
                            array($id,(int)$x['id'],(int)$x['value_id']));
                    }
                }
                foreach ($analogs as $index=>$x) {
                    $analogId=is_array($x)&&isset($x['id'])?$x['id']:(is_numeric($x)?$x:null);
                    if ($analogId!==null) {
                        $this->execute('INSERT INTO '.$this->table('product_analogs').' (product_external_id,analog_external_id,position) VALUES (?,?,?)',
                            array($id,(int)$analogId,(int)$index));
                    }
                }
            }

            if ($this->modx->exec('COMMIT') === false) { throw new RuntimeException('Could not commit staging transaction.'); }
        } catch (Exception $e) {
            $this->modx->exec('ROLLBACK');
            throw $e;
        }

        return array(
            'run_id'=>(int)$runId,'products'=>count($feed['products']),
            'module_links'=>$this->countTable('product_modules'),
            'product_category_links'=>$this->countTable('product_categories'),
            'product_property_links'=>$this->countTable('product_properties'),
            'product_attribute_links'=>$this->countTable('product_attributes'),
            'product_analog_links'=>$this->countTable('product_analogs')
        );
    }

    private function countTable($name)
    {
        $stmt=$this->modx->query('SELECT COUNT(*) AS total FROM '.$this->table($name));
        $row=$stmt?$stmt->fetch(PDO::FETCH_ASSOC):false;
        return $row?(int)$row['total']:0;
    }

    public function getStatus()
    {
        $counts=array();
        foreach (array('products','categories','colors','properties','property_values','attributes','attribute_values','product_modules','product_categories') as $name) {
            $counts[$name]=$this->countTable($name);
        }
        $stmt=$this->modx->query('SELECT * FROM '.$this->table('runs').' ORDER BY id DESC LIMIT 1');
        $last=$stmt?$stmt->fetch(PDO::FETCH_ASSOC):false;
        return array('counts'=>$counts,'last_run'=>$last?$last:null);
    }
}
