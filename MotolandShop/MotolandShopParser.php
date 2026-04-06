<?php
	
	require '../Parser.php';
	
	class MotolandShopParser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/catalog/mototekhnika/skutery_2/',
			'/catalog/mototekhnika/kvadrotsikly/',
			'/catalog/mototekhnika/mototsikly_1/',
			'/catalog/mototekhnika/mopedy/',
			
			'/catalog/lodki_motory',
			
			'/catalog/velotovary_sport_tovary/sup_board/',
			'/catalog/velotovary_sport_tovary/baydarki_krostek/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			// ищем подкатегории 
			// $subcats = pq('.section-compact-list .section-compact-list__info');
			// if($subcats->length) {
				// $needle_cats = [];
				// foreach($subcats as $subcat){
					// $needle_cats[] = $this->site . pq('a', $subcat)->attr('href');
				// }
				// $doc->unloadDocument();
				// foreach($needle_cats as $needle_cat ){
					// $this->get_content($needle_cat);
				// }
				// return ;
			// }
			
			foreach(pq('.catalog_block .item-title a') as $product_item) {
				$product = [];
				
				$product['link'] = $this->site . pq($product_item)->attr('href');
				
				// sleep(1);
				// $this->j($product['link'], 0);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.left_block .price_value_block  span.price_value')->text();
				
				$product['price'] = intval(preg_replace('/[\D]/', '', $price));
				
				// if(!$product['price']) {
					// $this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
				
				// }
				$product['name'] = pq('.breadcrumbs__item:last [itemprop="name"]')->text();
				
				$category = trim(pq('.breadcrumbs__link:last')->text());
				
				$product['stock'] = pq('.left_block .item-stock>.stock')->length;
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('#desc [itemprop="description"]')->html();
				
				$product['description'] = $description;
				
				$product['model'] = $product['sku'] = pq('.article__value')->text();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.product-detail-gallery__container [id^=photo], .product-detail-gallery__container .Magic360-container a img') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					$src = pq($img)->attr('src') ?? pq($img)->attr('data-big') ?? pq('link', $img)->attr('href');
					if($src) {
						$product['img'][] = $this->site . str_replace(' ', '%20', $src);
					}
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
				$props = [];
				
				$_props = pq('#props .options li');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('span')->text(),
					pq($prop)->find('b')->text()
					];
				}
				
				// $product['engine_type'] = null;
				
				// объем двигателя
				if($engine_vol = intval(pq('.extra-char:eq(0) .value')->text())) {
					
					$product['props'][] = ['Рабочий объём двигателя, см3', $engine_vol];
					
				}
				
				// мощность
				if($max_power = intval(pq('.extra-char:eq(1) .value')->text())) {
					
					$product['props'][] = ['Мощность мотора, л.с.', $max_power];
					
				}
				
				foreach($props as $prop) {
					
					$prop_name = preg_replace('/:$/', '', trim($prop[0]));
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					$prop_val = trim($prop[1]);
					// if($prop_name == 'Тип двигателя/охлаждение') {
						// list($engine_type, $cooling_type) = explode('/', $prop_val);
						// $product['props'][]  = ['Тип двигателя', $engine_type];
						// $product['props'][]  = ['Охлаждение', $cooling_type];
						// $product['engine_type'] = $engine_type;
						// continue;
					// }
					
					// if($prop_name == 'Код товара') {
						// $product['sku'] = $product['model'] = $prop_val;
					// }
					// if($prop_name == 'Тип') {
						// $category = $prop_val;
						// continue;
					// }
					if( mb_strtolower($prop_name) == 'бренд' ) {
						$product['manufacturer'] = ucfirst(strtolower($prop_val));
						continue;
					}
					// if($prop_name == 'Зажигание') {
						// $product['engine'] = $prop_val;
					// }
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;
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
				
					case ('Детские квадроциклы') :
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
				
					case ('Лодки/моторы') :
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
				$product['category'] = $category;
				if(!count($product['vendor_category'])) {
					// $this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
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
			// j('ищем другую страницу',0);
			$next_page = $doc->find('.flex-nav-next a');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new MotolandShopParser('motoland-shop.ru', 'https://motoland-shop.ru');
	
	$Parser->exec();

	set_error_handler( function() { echo $me; unserialize(file_get_contents('cache_data')); exit(); });