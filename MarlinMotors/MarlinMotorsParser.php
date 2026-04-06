<?php
	
	require '../Parser.php';
	
	class MarlinMotorsParser extends Parser {
	protected function init() {
			
			error_reporting(E_ALL & ~E_NOTICE);
			ini_set('display_errors', 1);
			
			set_time_limit(0);
			
			$root_folder = $_SERVER['DOCUMENT_ROOT'];
			
			require '../vendor/autoload.php';
			require './MarlinMotorsProduct.php';
			require '../Category.php';
			require_once($root_folder . '/admin/config.php');
			require_once($root_folder . '/system/startup.php');
			require_once($root_folder . '/system/library/request.php');
			
			file_put_contents(self::CACHE_FILE, '');
			
		}
		private $props = [];
		
		public function grab(){
			$needle_cats = [
			'/catalog/lodki/',
			'/catalog/motory/',
			'/catalog/aksessuary/vodometnye-nasadki/',
			'/catalog/sap-doski/',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			// $this->j($this->props);
			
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
				
				mysqli_set_charset($db_connection, 'utf-8');
				
				$this->Product = new MarlinMotorsProduct(self::CACHE_FILE, $db_connection, $this->opencart_instance);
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

		private function get_content ($cat_url) {
			$this->j('Категория ' . $cat_url, 0);
			$doc = phpQuery::newDocumentHtml($this->_file_get_contents($cat_url));
			
			foreach(pq('li.product .product__inner .product__title a') as $link) {

				// sleep(1);
				
				$product = [];	
				$product['link'] = $this->site . pq($link)->attr('href');
				$good_doc = phpQuery::newDocumentHtml($this->_file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.current-price');
				$price->find('.currency')->remove();
				$product['price'] = str_replace(' ', '', $price->text());
				
				if(!$product['price']) {
				
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name']  = pq('h1.h1')->text();
				$product['h1'] = $product['name'];
	
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				$description = pq('#description .body');
				$description->find('a,img')->remove();
				foreach($description->find('div') as $div) {
					if(!trim(pq($div)->html())) {
						pq($div)->remove();
					}
				}
				$product['description'] = $description->html();
				$product['description'] .= pq('#characteristics .body')->html();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.gallery__big a[data-fancybox="gallery"]') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('href');
				}
				
				
				// поиск атрибутов
				$props_aliases = [
					'Вес, кг'=>'Вес (кг)',
					'Длина, см'=>'Длина, см',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Количество мест'=>'Пассажировместимость',
					'Грузоподъемность, кг'=>'Грузоподъемность, кг',
					'Мощность, л.с.'=>'Мощность мотора, л.с.',
				];
				// j($product,0);
				$product['props'] = [];
				
				foreach(pq('#characteristics .param-list__item') as $prop) {
					$prop_val = trim(pq('.param-list__value', $prop)->text());
					$prop_name = trim(pq('.param-list__param', $prop)->text());
					
					// $this->props[] = $prop_name;
					// $this->props = array_unique($this->props);
					// continue;
					
					if($prop_name == 'Модель') {
						$product['model'] = $prop_val;
						continue;
					}
					if($prop_name == 'Производитель') {
						$product['manufacturer'] = $prop_val;
						continue;
					}
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					$product['props'][] = [$prop_name, $prop_val];
				}
				// continue;
				$col_props = array_column($product['props'], 1, 0);
				// лодки
				if(strpos($cat_url, '/catalog/lodki') !== false){ 
					$product['manufacturer'] = 'SMarine';
					$vendor_category = 'Лодки и катера@@Лодки ПВХ';
					$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'];
					if(isset($col_props['Тип днища'])){
						if($col_props['Тип днища'] == 'НДНД (надувное дно низкого давления)') {
							$product['vendor_category'][] = $vendor_category . '@@Лодки с надувным дном';
						}
					}
					if(isset($col_props['Материал пайола'])){
						$product['vendor_category'][] = $vendor_category . '@@Пайольные';
					}
					if(isset($col_props['Диаметр фальшборта, см'])){
						$product['vendor_category'][] = $vendor_category . '@@С фальшбортом';
					}
					
					// раскидываем по категориям тегов по длине лодки
					if(isset($col_props['Длина, см'])){
						$length = (int)$col_props['Длина, см'];
						if( $length >= 300 && $length <= 350) {
							$product['vendor_category'][] = $vendor_category . '@@от 3 до 3,5 м';
						}
						if( $length > 350 && $length < 400) {
							$product['vendor_category'][] = $vendor_category . '@@от 3.6 до 3.9 м';
						}
						if( $length >= 400 && $length <= 500) {
							$product['vendor_category'][] = $vendor_category . '@@от 4 до 5 м';
						}
						if( $length >= 340 && $length <= 420) {
							$product['vendor_category'][] = $vendor_category . '@@под мотор 9,9 л/с';
						}
					}
					$product['vendor_category'][] = $vendor_category . '@@Килевые';
				} //лодочные моторы
				elseif(strpos($cat_url, '/catalog/motory') !== false){
					
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					
					if(isset($col_props['Система подачи топлива']) && $col_props['Система подачи топлива'] == 'электронный впрыск'){
						$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
					}
					if(isset($col_props['Количество тактов']) && $col_props['Количество тактов'] == '2'){
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
					}
					if(isset($col_props['Количество тактов']) && $col_props['Количество тактов'] == '4'){
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
					}
				} // водометные насадки
				elseif(strpos($cat_url, '/catalog/aksessuary/vodometnye-nasadki') !== false){
					$product['vendor_category'][] = 'Лодочные моторы@@Водометные насадки';
				}
				elseif(strpos($cat_url, '/catalog/sap-doski') !== false){
					$product['vendor_category'][] = 'САП-доски';
				}
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}
								
				// $this->j($product);
				
				$good_doc->unloadDocument();
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
				// return;
			}
			
			// j('ищем другую страницу',0);
			$next_page = $doc->find('.paginator.paginator-bottom a.bxmaker__ajaxpagenav__pg-content-item-next');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
		public static function _file_get_contents ( $url, $post = null ) {
			
			$ch = curl_init( $url );
			if ($post) {
				curl_setopt($ch, CURLOPT_POST, 1);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post, '', '&'));
			}
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch, CURLOPT_MAXREDIRS, 2);
			curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_HEADER, false);
			$html = curl_exec($ch);
			curl_close($ch);	
			
			return $html;
			
		}
		
		
	}
	
	$Parser = new MarlinMotorsParser('marlinmotors.ru', 'https://marlinmotors.ru');
	
	$Parser->exec();
