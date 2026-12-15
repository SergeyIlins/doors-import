<?php

class doImportSiteCatListProcessor extends modObjectGetListProcessor
{
    public $objectType = 'modResource';
    public $classKey = 'modResource';
    public $defaultSortField = 'menuindex';
    public $defaultSortDirection = 'ASC';
    public $defaultLimit = 0;
    //public $permission = 'list';


    /**
     * We do a special check of permissions
     * because our objects is not an instances of modAccessibleObject
     *
     * @return boolean|string
     */
    public function beforeQuery()
    {
        if (!$this->checkPermissions()) {
            return $this->modx->lexicon('access_denied');
        }

        return true;
    }


    /**
     * @param xPDOQuery $c
     *
     * @return xPDOQuery
     */
    public function prepareQueryBeforeCount(xPDOQuery $c)
    {
        $query = trim($this->getProperty('query'));
        $_pre = [
            'isfolder' => 1,
            'published' => 1,
        ];
        if ($query) {
            $_pre['pagetitle:LIKE'] = "%{$query}%"; 
        }

        $c->where($_pre);
        return $c;
    }


    /**
     * @param xPDOObject $object
     *
     * @return array
     */
    // public function prepareRow(xPDOObject $object)
    // {
    //     $array = $object->toArray();
    //     // print_r($array);
    //     $result['set_name'] = $array['set_name'];
    //     $result['set_value'] = $array['set_value'];
    //     return $result;
    // }

}

return 'doImportSiteCatListProcessor';