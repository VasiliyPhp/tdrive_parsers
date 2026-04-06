<?php
	
	require '../vendor/JSON.php';
	require '../Parser.php';
	
	class B2bMotolandShopParser extends Parser {
		
		private $login, $pass;
		private $props; 
		public function __construct($vendor, $site, $login, $pass) {
			
			$this->login = $login; 
			$this->pass = $pass;
			parent::__construct($vendor, $site);
			
		}
		
		public function grab(){

			$this->auth();
			
			$this->j('авторизовались', 0);
			
			$needle_cats = [
			
			'/catalog/mototekhnika/skutery/',
			'/catalog/mototekhnika/atv/',
			'/catalog/mototekhnika/mototsikly_dorozhnye/',
			'/catalog/mototekhnika/mototsikly_krossovye/',
			'/catalog/mototekhnika/pitbayki/',
			'/catalog/mototekhnika/enduro/',
			'/catalog/mototekhnika/mopedy/',
			
			'/catalog/lodki_motory/',
			
			'/catalog/velotovary_sport_tovary/sup_board/',
			'/catalog/velotovary_sport_tovary/baydarki_krostek/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$content = $this->_file_get_contents($cat_url);
			$content = preg_replace('/<div class="bg-primary text-white kt-user-card-v4__initials">.*/', '', $content);
			$doc = phpQuery::newDocumentHtml($content );		
			$this->j('Категория ' . $cat_url, 0);
			
			preg_match('/items:(.*),/', $doc->html(), $items);
			$items[1] = str_replace("'", '"', $items[1]);
			$items[1] = str_replace("Infinity", '""', $items[1]);
			$items = json_decode($items[1]);
			// j($items);
			foreach( $items as $product_item) {
				$product = [];
				$in_stock = $product_item->products->{$product_item->selected}->inStock;
				$product['link'] = $this->site . $product_item->url;
				
				// sleep(1);

				if($in_stock < 1) {
					$this->j('Нет в наличии ' . $product['link'], 0);
					continue;
				}
				if( isset($product_item->labels[0]) && $product_item->labels[0]->code == 'OZHIDAETSYA') {
					$this->j('Нет в наличии (ожидается) ' . $product['link'], 0);
					continue;
				}
				
				$this->j($product['link'], 0);
				$content = $this->_file_get_contents($product['link']);
				$content = preg_replace('/<div class="bg-primary text-white kt-user-card-v4__initials">.*/', '', $content);
				$good_doc = phpQuery::newDocumentHtml($content);
				// $this->j($good_doc->__toString());
				
				$price = preg_match("/'catalog_price_scale_1_num':(\d+),/", $good_doc->html(), $prices);
				$price = $prices[1] ?? 0;
				$product['price'] = $price;
				
				$product['name'] = pq('.kt-subheader__title:eq(0)')->text();
				
				$product['category'] = $category = trim(pq('.kt-subheader__breadcrumbs a.kt-subheader__breadcrumbs-link:last')->text());
				
				$product['vendor'] = $this->vendor;
				
				foreach( pq('.kt-portlet') as $portlet ) {
				
					if( pq('.kt-portlet__head-title', $portlet)->text() == 'Описание' ) {
						$description = pq('.kt-portlet__body', $portlet)->html();
						$product['description'] = $description;
					}
				}
				
				
				// $product['model'] = $product['sku'] = pq('.article__value')->text();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				preg_match('/new CatalogElement([^;]+);/sm', pq('script')->html(), $images);
				$images[1] = preg_replace('/^\((.*)\)$/sm', '[$1]', $images[1]);
				$images[1] = str_replace("'", '"', $images[1]);
				$json = new Services_JSON();
				
				$images = $json->decode($images[1])[0]->images;
				$count_imgs = 0;
				foreach($images as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					$product['img'][] = $this->site . str_replace(' ', '%20', $img->src);
				}
				
				$product['img'] = array_unique($product['img']);
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				
				// $this->j($product);
				// поиск атрибутов
				$props_aliases = [
					'Рабочий объём'=>'Рабочий объём двигателя, см3',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Объем двигателя'=>'Рабочий объём двигателя, см3',
					'Рабочий объем, куб.см'=>'Рабочий объём двигателя, см3',
					'Объём, см.куб'=>'Рабочий объём двигателя, см3',
					'Объём цилиндров рабочий, см. куб.'=>'Рабочий объём двигателя, см3',
					'Рабочий объем двигателя, (см³).'=>'Рабочий объём двигателя, см3',
					'Объем двигателя, куб.см'=>'Рабочий объём двигателя, см3',
					'Вес самой лодки, кг'=>'Вес (кг)',
					'Сухой вес, кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Полная масса, кг'=>'Вес (кг)',
					'Вес:'=>'Вес (кг)',
					'Вес'=>'Вес (кг)',
					'Вес, (кг)'=>'Вес (кг)',
					'Система охлаждения'=>'Охлаждение',
					'Система запуска'=>'Запуск двигателя',
					'Запуск'=>'Запуск двигателя',
					'Габариты в собранном состоянии (ДхШхВ)'=>'Габаритные размеры, мм',
					'Тип запуска'=>'Запуск двигателя',
					'Тип системы зажигания'=>'Зажигание',
					'Система зажигания'=>'Зажигание',
					'Кол-во цилиндров'=>'Количество цилиндров',
					'Кол-во цилиндров, шт.'=>'Количество цилиндров',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальное количество оборотов'=>'Максимальные обороты двигателя, об/мин',
					'Макс. обороты'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты двигателя, (об/мин)'=>'Максимальные обороты двигателя, об/мин',
					'Максимальная мощность, л.с. (кВт)'=>'Мощность мотора, л.с.', // для лодок
					'Максимальная мощность мотора, л.с'=>'Мощность мотора, л.с.', // для лодок
					'Мощность, л.с./кВт'=>'Мощность мотора, л.с.',
					'Мощность (л.с)'=>'Мощность мотора, л.с.',
					'Мощность'=>'Мощность мотора, л.с.',
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
					'Управление'=>'Система управления',
					'Тип управления'=>'Система управления',
					'Высота транца, (мм)'=>'Высота транца, мм',
				];
				
				$product['props'] = [];
				$_props = [];
				$props = [];
				
				foreach( pq('.kt-portlet') as $portlet ) {
				
					if( pq('.kt-portlet__head-title', $portlet)->text() == 'Характеристики' ) {
						$_props = pq('.kt-portlet__body .form-group', $portlet);
					}
				}
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('label')->text(),
					pq($prop)->find('div.form-control-plaintext')->text()
					];
				}
				
				foreach($props as $prop) {
					
					$prop_name = preg_replace('/:$/', '', trim($prop[0]));
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					$prop_val = trim($prop[1]);
					// $this->props[] = $prop_name;
					// $this->props = array_unique($this->props);
					// continue;
					if( in_array($prop_name, [
						'Балансирный вал',
						'Высота по седлу (мм)',
						'Счет-моточасов',
						'База по осям (мм)',
						'Родительский контроль',
						'Прозрачный бак',
						'Диаметр проводов питания (мм)',
						'Диапазон изменения',
						'Дистанционное управление',
						'Комплект поставки',
						'Максимальная тяга (Lb/кг)',
						'Максимальная электрическая мощность (Вт)',
						'Максимальное потребление тока (Ачас)',
						'Максимальный вес якоря, кг',
						'Минимальная рекомендумая емкость АКБ (Ачас)',
						'Габариты в коробке (ДхШхВ)',
						'Скорость подъема якоря, м/мин',
						'Свеча',
						'Способ управления',
						'Среднее потребление тока (Ачас)',
						'Требуемый аккумулятор',
					]) ) {
						continue;
					}
					if( mb_strtolower($prop_name) == 'бренд' ) {
						$product['manufacturer'] = ucfirst(strtolower($prop_val));
						continue;
					}
					if($prop_name == 'Артикул') {
						$product['sku'] = $product['model'] = $prop_val;
						continue;
					}
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				// continue;
				// $this->j($product);
				// if(!isset($product['manufacturer'])) {
					// $this->j('Нет производителя ' . $product['link']);
				// }
				$product['manufacturer'] = $product['manufacturer'] ?? null;
				$i = 0;
				switch($category) {
				
					case ('Скутеры') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][++$i] = 'Мотоциклы и скутеры@@Скутеры';
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Скутеры ' . $product['manufacturer'];
						}
						break;
				
					case ('Мотоциклы дорожные') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][++$i] = 'Мотоциклы и скутеры@@Мотоциклы';
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Мотоциклы ' . $product['manufacturer'];
						}
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Дорожные';
						break;				
					case ('Эндуро') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Эндуро';
						$product['vendor_category'][++$i] = 'Мотоциклы и скутеры@@Мотоциклы';;
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Мотоциклы ' . $product['manufacturer'];
						}
						break;	
					case ('Мотоциклы кроссовые') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Кроссовые';
						$product['vendor_category'][++$i] = 'Мотоциклы и скутеры@@Мотоциклы';
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Мотоциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Питбайки') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Питбайки';
						$product['vendor_category'][++$i] = 'Мотоциклы и скутеры@@Мотоциклы';
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Мотоциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Мопеды') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мопеды';
						$product['vendor_category'][++$i] = 'Мотоциклы и скутеры@@Мотоциклы';
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Мотоциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Электро') :
						$product['is_kvadro'] = true;
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][++$i] = 'Электротранспорт@@Электроквадроциклы';					
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Электроквадроциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Детские') :
						$product['is_kvadro'] = true;
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Детские';					
						$product['vendor_category'][++$i] = 'Мототехника@@Квадроциклы';					
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Квадроциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Утилитарные') :
						$product['is_kvadro'] = true;
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Утилитарные';					
						$product['vendor_category'][++$i] = 'Мототехника@@Квадроциклы';					
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Квадроциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Спортивные') :
						$product['is_kvadro'] = true;
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Спортивные';					
						$product['vendor_category'][++$i] = 'Мототехника@@Квадроциклы';					
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Квадроциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Снегоходы') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][++$i] = 'Мототехника@@Снегоходы';
						$product['name'] = str_replace('Запчасти', 'Комплект для сборки', $product['name']);
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Снегоходы ' . $product['manufacturer'];
						}
						break;
				
					case ('Sup-board') :
						$product['manufacturer'] = 'MotoLand';
						$product['vendor_category'][++$i] = 'САП-доски';
						break;
				
					case ('Байдарки KROSTEK') :
						$product['manufacturer'] = 'KROSTEK';
						$product['vendor_category'][++$i] = 'Лодки и катера@@Байдарки';
						break;
				
					case ('Лодочные моторы, лодки ZONGSHEN') :
					case ('Лодочные моторы BREEZE') :
						if( strpos(mb_strtolower($product['name']), 'breeze') !== false) {
							$product['manufacturer'] = 'Breeze';
						}
						elseif( strpos(mb_strtolower($product['name']), ' zongshen') !== false) {
							$product['manufacturer'] = 'Zongshen';
						}
						
						
						$product['vendor_category'][++$i] = 'Лодочные моторы';
						if($product['manufacturer']) {
							$product['vendor_category'][$i] .= '@@Лодочные моторы ' . $product['manufacturer'];
						}
						if(stripos($product['name'], 'Водометная насадка') !== false){
							$product['vendor_category'][] = 'Лодочные моторы@@Водометные насадки';
						}
						if(stripos($product['name'], '4х тактный') !== false){
							$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
						}
						if(stripos($product['name'], '2х тактный') !== false){
							$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
						}
						if(stripos($product['name'], 'лодка') !== false){
							$product = null;
							continue 2;
						}
						break;
				
				}
				if(isset($product['is_kvadro'])) {
					if(strpos($product['name'], 'Комплект пластика (п)') !== false or
						strpos($product['name'], 'Зимний комплект для квадроциклов') !== false or
						strpos($product['name'], 'Запчасти для') !== false ) {
							$product['name'] = $product['name'] . ' (Машинокомплект)';
						}
					$product['name'] = str_replace( ['Комплект пластика (п)', 'Зимний комплект для квадроциклов', 'Запчасти для'],'Квадроцикл', $product['name']);
				}
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}
				
				
				$product['vendor_category']  = array_values($product['vendor_category']);
				
				if(isset($product['engine']) && $product['engine'] == 'CDI-микрокомпьютер') {
					$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
				}
				
				// $this->j($product);
				
				$good_doc->unloadDocument();
				$goods = [];
				try {
					if(file_exists(static::CACHE_FILE)){
						$goods = unserialize(file_get_contents(static::CACHE_FILE));
					}
				} catch(ErrorException $e) {
					$this->j($e->getMessage(), 0 );
					$this->j($content);
				}
				// if( !$product['manufacturer'] ) {
					// $this->j('Нет производителя, ' . $product['link']);
				// }
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
			}
			
			
			// поиск следущей страницы 
			$this->j('ищем другую страницу',0);
			$matches = [];
			preg_match('/"currentPage":(\d+),"totalRecords":"(\d+)"/', $doc->html(), $matches);
			// $this->j($matches);
			$items2page = 50;
			$cur_page = $matches[1];
			$total_items = $matches[2];
			if ( $cur_page * $items2page > $total_items) {
				$this->j($cat_url . ' нет следущей страницы', 0);
			}
			else {
				$cat_url = preg_replace('/\?PAGEN.*$/', '', $cat_url);
				$href = $cat_url . '?PAGEN_1=' . ++$cur_page;
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
		private function auth() {
		
			$array = array(
			'AUTH_FORM' => 'Y',
			'TYPE' => 'AUTH',
			'backurl' => '/',
			'USER_LOGIN' => $this->login,
			'USER_PASSWORD' => $this->pass,
			'USER_REMEMBER' => 'Y',
			'Login' => 'Войти',
			);		
			
			$html = $this->_file_get_contents ($this->site . '/?login=yes', $array);
			if( strpos($html, $this->login) === false ) {
				throw new \Exception('Ошибка авторизации');
			}
			
			
		}
		
		private function _file_get_contents ( $url, $post = null ) {
			
			$ch = curl_init( $url );
			if ($post) {
				curl_setopt($ch, CURLOPT_POST, 1);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post, '', '&'));
			}
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_HEADER, false);
			$html = curl_exec($ch);
			curl_close($ch);	
			
			return $html;
			
		}
		
	}
	
	$Parser = new B2bMotolandShopParser('b2b.motoland-shop.ru', 'https://b2b.motoland-shop.ru', 'tehnodrive-154@yandex.ru', '12345678');
	
	$Parser->exec();

