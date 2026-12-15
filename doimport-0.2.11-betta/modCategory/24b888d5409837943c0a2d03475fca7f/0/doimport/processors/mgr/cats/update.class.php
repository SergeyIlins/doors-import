<?php

class doimportCatsUpdateProcessor extends modObjectUpdateProcessor
{
    public $objectType = 'doimportCats';
    public $classKey = 'doimportCats';
    public $languageTopics = ['doimport'];
    //public $permission = 'save';


    /**
     * We doing special check of permission
     * because of our objects is not an instances of modAccessibleObject
     *
     * @return bool|string
     */
    public function beforeSave()
    {
        if (!$this->checkPermissions()) {
            return $this->modx->lexicon('access_denied');
        }

        return true;
    }


    /**
     * @return bool
     */
    public function beforeSet()
    {
        $id = (int)$this->getProperty('id');
        $ext_id = trim($this->getProperty('ext_id'));
        if (empty($id)) {
            return $this->modx->lexicon('doimport_item_err_ns');
        }

        if (empty($ext_id)) {
            $this->modx->error->addField('ext_id', $this->modx->lexicon('doimport_cats_err_id'));
        } elseif ($this->modx->getCount($this->classKey, ['ext_id' => $ext_id, 'id:!=' => $id])) {
            $this->modx->error->addField('ext_id', $this->modx->lexicon('doimport_cats_err_ae'));
        }

        return parent::beforeSet();
    }
}

return 'doimportCatsUpdateProcessor';
