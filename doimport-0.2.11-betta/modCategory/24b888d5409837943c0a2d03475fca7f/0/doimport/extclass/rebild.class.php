<?php

class ReBild
{
	private $modx;
	private $conf;

	public function __construct($modx, $conf = [])
	{
		$this->modx = $modx;
		$this->conf = $conf;
		$this->modx->addPackage('im1ctoms2', MODX_CORE_PATH.'components/im1ctoms2/model/','modx_');
	}
	
	public function reOpt($opts = [])
	{
		$result = [];
        // use 
        	// print_r($opts);
        foreach ($opts as $okey => $opt) {
            $im1CtoMS2_opt = $this->modx->getCollection('im1ctoms2OptUnic', ['un_type' => $okey, 'active' => 1]);
            if ($im1CtoMS2_opt != null) {
            	foreach ($opt as $O) {
            		$find = false;
	                foreach ($im1CtoMS2_opt as $ukey => $U) {
	                    if ($U->get('un_name') == mb_strtoupper($O)) {
	                        $result[$okey][] = [
	                            'val'    => $O,
	                            'altval' => $U->get('un_val')
	                        ];
	                        $find = true;
	                        break;
	                    }
                	}
                	if (!$find) {
                        $result[$okey][] = [
                            'val'    => $O,
                            'altval' => '',
                        ];
                	}
                }
            }
            // code...
        }
        // print_r($result);
		// $result[] = $opts;
        // $result = ['dsdsd','asdads'];
        return $result;
	}	


	private function f_clear_phone($phone) {
		$bad_simbol = array("8 (", "+7(", "+7 (", "8(", "(", ")", "-", "_", " ", "+7", "*");
		$result = str_replace($bad_simbol, "", $phone);
		$result = preg_replace("/[^,.0-9]/", '', $result);
		$result = substr($result, -10);
		return $result;
	}
}