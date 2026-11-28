<?php
	// ob_implicit_flush(true);
	// ob_end_flush();
	// @ini_set('output_buffering','Off');
    // @ini_set('zlib.output_compression',0);
	abstract class Parser {
		
		protected const CACHE_FILE = 'cache_data';
		
		protected $Category;
		
		protected $Product;
		
		protected $root_folder;
		
		protected $aliases = [];
		
		protected $vendor;
		
		protected $opencart_instance;
		
		protected $site;
		
		protected function init() {
			
			error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
			ini_set('display_errors', 1);
			
			set_time_limit(0);
			
			$root_folder = $_SERVER['DOCUMENT_ROOT'];
			
			require '../vendor/autoload.php';
			require '../Product.php';
			require '../Category.php';
			require_once($root_folder . '/admin/config.php');
			require_once($root_folder . '/system/startup.php');
			require_once($root_folder . '/system/library/request.php');
			
			file_put_contents(self::CACHE_FILE, '');
			
		}
		
		public function exec(){
			try {
				$script_url = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
				isset($_GET['from_cron']) && $this->mail('tehnodrive-154@yandex.ru, mister.sergeew-v@yandex.ru', 'start parsing ' . $this->vendor, $this->vendor . "\r\n\r\n" . $script_url);
				$this->grab();
				$this->opencart_instance = $this->get_opencart_instance();
				
				$db_connection = mysqli_connect(
				$this->opencart_instance->get('config')->get('db_hostname'),
				$this->opencart_instance->get('config')->get('db_username'),
				$this->opencart_instance->get('config')->get('db_password'),
				$this->opencart_instance->get('config')->get('db_database')
				);
				
				mysqli_set_charset($db_connection, 'utf8');
				
				$this->Product = new Product(self::CACHE_FILE, $db_connection, $this->opencart_instance);
				$this->Category = new Category(self::CACHE_FILE, $db_connection, $this->opencart_instance);
				
				$this->Category->make_cats();
				
				$result = $this->Product->record_goods();
				
				isset($_GET['from_cron']) && $this->mail('tehnodrive-154@yandex.ru, mister.sergeew-v@yandex.ru', 'parsing report ' . $this->vendor, 'Добавлено товаров: ' . $this->Product->count_add . "\r\nУдалено (или обнулено): " . $this->Product->count_del . "\r\nИзменего цен: " . $this->Product->count_price_change . "\r\n\r\n" . $script_url);
				
			}
			catch (CException $e) {
				
				// echo $e->getMessage() . ' на  ' . $e->getLine() . ' строке';
				isset($_GET['from_cron']) && $this->mail('tehnodrive-154@yandex.ru, mister.sergeew-v@yandex.ru', 'ERROR ' . $this->vendor, 'Не найдено товаров в парсере ' . $this->vendor . "\r\n\r\n" . $script_url . "\r\n\r\n" . $e->getMessage());
				die;
			}
		}
		
		public function __construct($vendor, $site) {
			$this->vendor = $vendor;
			$this->site = $site;
			$this->init();
		}
		
		protected function set_aliases ($aliases){
			
			$this->aliases = $aliases;
			
		}
		
		abstract function grab();
		
		protected function get_opencart_instance() {
			$registry = new Registry();
			$config = new Config();
			$config->load('default');
			$config->load('admin');
			$registry->set('config', $config);
			$registry->set('request', new Request());
			$registry->set('event', new Event($registry));
			$registry->set('load', new Loader($registry));
			$registry->set('proxy', new Proxy($registry));
			$registry->set('cache', new Cache($registry->get('config')->get('cache_type'), $registry->get('config')->get('cache_expire')));
			
			$registry->set('db', new DB($config->get('db_type'), $config->get('db_hostname'), $config->get('db_username'), $config->get('db_password'), $config->get('db_database'), $config->get('db_port')));
			
			$registry->get('load')->controller('startup/startup');
			return $registry;
			
		}
		
		protected function mail($to, $subject, $message) {
			
			$to = explode(',', $to);
			
			foreach($to as $email) {
				mail($email, $subject, $message);
			}
			
		}
		
		public static function translate($string) {
			// j('translate',0); j($string,0);
			$rustolat = array(
			'жё' => 'zho',  // жёлоб -> zholob
			'жю' => 'zhu',  // жюри -> zhuri
			'чё' => 'cho',  // чёлка -> cholka
			'щё' => 'shcho',    // щётка -> shchotka
			'щ' => 'shch',
			'шю' => 'shu',  // парашют -> parashut
			'ч' => 'ch',
			'ц' => 'ts',
			'х' => 'kh',
			'ю' => 'yu',
			'я' => 'ya',
			'ё' => 'yo',
			'ж' => 'zh',
			'ш' => 'sh',
			'а' => 'a',
			'б' => 'b',
			'в' => 'v',
			'г' => 'g',
			'д' => 'd',
			'е' => 'e',
			'з' => 'z',
			'и' => 'i',
			'й' => 'j',
			'к' => 'k',
			'л' => 'l',
			'м' => 'm',
			'н' => 'n',
			'о' => 'o',
			'п' => 'p',
			'р' => 'r',
			'с' => 's',
			'т' => 't',
			'у' => 'u',
			'ф' => 'f',
			'ъ' => '',
			'ы' => 'y',
			'ьо' => 'io',   // бульон -> bulion
			'ь' => '',
			'э' => 'e',
			'шё' => 'sho',  // шёлк -> sholk
			);
			
			// j($string, 0);
			$callback_func = function($m) use ($rustolat){ 
				return $rustolat[$m[0]];
			};
			$obfuscated =  trim( mb_strtolower(preg_replace('/\s+/u', '-', preg_replace('/\W+/u', ' ', $string) )), '-');
			// j($obfuscated,0);
			$rustolat_re = '/'. implode("|", array_keys($rustolat)) .'/';
			// j($rustolat_re,0);
			$res = preg_replace_callback($rustolat_re, $callback_func, $obfuscated);
			// j($res);
			return $res;
		}
		
		
		public static function j($m, $die = 1){
			
			$t = microtime(true);
			if(is_array($m) or is_object($m)){
				$m = print_r($m, true);
			}
			$t1=(float) round($t,3);$t2=(int)floor($t);
			$t =substr(round($t1-$t2,3),2);
			echo '<pre>'.date('H:i:s.'),$t,' - '.$m.'</pre>';
			if ( $die ) {
				throw new CException($m);
			}
			flush();
			@ob_flush();
		}
	}
	
	class CException extends Exception {}
	
	function j($m, $die = 1) {
		call_user_func( ['Parser', 'j'], $m, $die);
		
	}	