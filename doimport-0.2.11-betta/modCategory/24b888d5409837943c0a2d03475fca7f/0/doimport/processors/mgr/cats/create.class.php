<?php

class doimportCatsCreateProcessor extends modObjectCreateProcessor
{
    public $objectType = 'doimportCats';
    public $classKey = 'doimportCats';
    public $languageTopics = ['doimport'];
    //public $permission = 'create';


    /**
     * @return bool
     */
    public function beforeSet()
    {
        $ext_id = trim($this->getProperty('ext_id'));
        if (empty($ext_id)) {
            $this->modx->error->addField('ext_id', $this->modx->lexicon('doimport_cats_err_id'));
        } elseif ($this->modx->getCount($this->classKey, ['ext_id' => $ext_id])) {
            $this->modx->error->addField('ext_id', $this->modx->lexicon('doimport_cats_err_ae'));
        }

        return parent::beforeSet();
    }

}

return 'doimportCatsCreateProcessor';