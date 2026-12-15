<?php
/**
 * @load $modx->getService('zq', 'zq', MODX_CORE_PATH . 'components/doimport/extclass/', []);
 * @use $modx->zq->clear_phone($phone);
 * 
*/

class zq 
{
	private $conf;
	public $monthRuEng;
	public $month_arr;
	public $monthShotArr;
	function __construct($conf)
	{
		$this->conf = $conf;
		$this->monthRuEng = [
			'Янв' => 'Jan',
			'Фев' => 'Feb',
			'Мар' => 'Mar',
			'Апр' => 'Apr',
			'Май' => 'May',
			'Июн' => 'Jun',
			'Июл' => 'Jul',
			'Авг' => 'Avg',
			'Сен' => 'Sen',
			'Окт' => 'Oct',
			'Ноя' => 'Nov',
			'Дек' => 'Dec',
		];
		$this->monthShotArr = [
			'01' => 'Янв', 
			'02' => 'Фев', 
			'03' => 'Мар', 
			'04' => 'Апр', 
			'05' => 'Мая', 
			'06' => 'Июн', 
			'07' => 'Июл', 
			'08' => 'Авг', 
			'09' => 'Сен', 
			'10' => 'Окт', 
			'11' => 'Ноя', 
			'12' => 'Дек'
		];

		$this->monthArr = [
			'01' => 'Января', 
			'02' => 'Февраля', 
			'03' => 'Марта', 
			'04' => 'Апреля', 
			'05' => 'Мая', 
			'06' => 'Июня', 
			'07' => 'Июля', 
			'08' => 'Августа', 
			'09' => 'Сентября', 
			'10' => 'Октября', 
			'11' => 'Ноября', 
			'12' => 'Декабря'
		];
	}
	//чистый телефон ДОСТАЛО
	public function clear_phone($phone) {
		$bad_simbol = array("8 (", "+7(", "+7 (", "8(", "(", ")", "-", "_", " ", "+7", "*");
		$result = str_replace($bad_simbol, "", $phone);
		$result = preg_replace("/[^,.0-9]/", '', $result);
		$result = substr($result, -10);
		return $result;
	}
	public function clearID($doClearID, $pl = false) {
		if(!is_numeric($doClearID)) {
			$doClearID = (int)$doClearID;
		}
		if ($pl != false && $doClearID == 0) {
			$doClearID = $pl;
		}
		return $doClearID;
	}

	public function dateRU($input, $type='short') {
		$time = date("d-m-Y", $input);
		$month = date("m", $input);
		$day = date("d", $input);
		$year = date("Y", $input);
		if ($type == 'short') {
			return $day."-".$this->monthShotArr[$month];
		}
		return $day."-".$this->monthArr[$month]."-".$year;
	}
	public function create_fold($fname) {
		$_sdr = MODX_BASE_PATH;
		$fname = 'assets/'.$fname;
		$fileAR = explode('/', $fname);
		$Dir = '';
		foreach ($fileAR as $MD) {
			$Dir .= $MD.'/';
			if (!is_dir($_sdr.$Dir)) {
				mkdir($_sdr.$Dir, 0777);
			}
		}
		return $Dir;
	}

	public function mergImg($list_url = [], $path_img = 'creatimg'){
		$tmp_path_img = $this->create_fold('tmpimg');
		$tmp = [];
		$types = ['','gif','jpeg','png'];
		$w_o = $h_o = 0;
		foreach ($list_url as $img_url) {
			$img_set = [];

			$name_img = basename($img_url);
			$path_img_full = MODX_BASE_PATH.$tmp_path_img.$name_img;
			$file = file_get_contents($img_url);
			file_put_contents($path_img_full, $file);
			// получение параметров временной картинки
			list($img_set['w_i'], $img_set['h_i'], $img_set['type']) = getimagesize($path_img_full);
			$func = 'imagecreatefrom'.$types[$img_set['type']];
			$img_set['img'] = $func($path_img_full);
			$img_set['path'] = $path_img_full;
			$tmp[] = $img_set;
			
			// выходные значения
			$w_o += (float)$img_set['w_i'];
			$h_o = $img_set['h_i'];
		}
		$dst = imagecreatetruecolor($w_o-1, $h_o-1);
		$x = $y = 0;
		foreach ($tmp as $img_t) {
			imagecopymerge($dst, $img_t['img'], $x, $y, 0, 0, $w_o, $h_o, 100);
			$x += $img_t['w_i'];
			unlink($img_t['path']);
		}
		$path_img = $this->create_fold($path_img);
		imagejpeg($dst,MODX_BASE_PATH.$path_img.$name_img,100);

		imagedestroy($dst);
		unset($tmp, $img_set);

		return $path_img.$name_img;
	}
}
