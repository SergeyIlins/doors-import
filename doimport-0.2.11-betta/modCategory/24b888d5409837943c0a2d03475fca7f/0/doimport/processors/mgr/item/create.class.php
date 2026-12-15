<?php

class doImportItemCreateProcessor extends modObjectCreateProcessor
{
    public $objectType = 'doImportItem';
    public $classKey = 'doImportItem';
    public $languageTopics = ['doimport'];
    //public $permission = 'create';


    /**
     * @return bool
     */
    public function beforeSet()
    {
        $name = trim($this->getProperty('name'));
        if (empty($name)) {
            $this->modx->error->addField('name', $this->modx->lexicon('doimport_item_err_name'));
        } elseif ($this->modx->getCount($this->classKey, ['name' => $name])) {
            $this->modx->error->addField('name', $this->modx->lexicon('doimport_item_err_ae'));
        }

        return parent::beforeSet();
    }

}

return 'doImportItemCreateProcessor';