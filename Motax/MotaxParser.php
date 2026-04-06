<?php
	
	require '../Parser.php';
	
	class MotaxParser extends Parser {
		
		protected $brends = [
			'motax',
			// 'kta',
			// 'pwr',
			// 'progasi', 
			// 'apollo',
			// 'тарпан',
			// 'бурлак',
			// 'sputnik',
			// 'беркут',
			// 'irbis',
			// 'wels',
			// 'Gekkon Snow'
			
			// Электровелосипеды берем все, в остальных категориях берем только те товары где в названии есть слово motax 
			// лодочные моторы не берем
		];
		
		public function grab(){

			$needle_cats = [
			
			'/catalog/kvadrocikly/',
			'/catalog/motorcycles/',
			'/catalog/motobuksirovshiki/',
			'/catalog/snegokhody/',
			'/catalog/ebikes/',
			//'/catalog/baggie/',
			//'/catalog/snegoborshiki/',
			//'/catalog/vodomotorika/',
			// '',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			$this->j('Категория ' . $cat_url, 0);
			foreach(pq('.products-grid .product-col') as $product_item) {
				
				pq('.product-card-footer .btn-fast-buy', $product_item)->remove();
				if(strpos(pq('.product-card-label-SALELEADER', $product_item)->text(), 'Витринный образец') !== false ) {
					continue;
				}
				// $this->j($this->site . pq('.product-card-inner>a', $product_item)->attr('href'), 0);
				// continue;
				$_name = trim(pq('.product-card-inner>a>.product-card-name', $product_item)->text());
				$product = [];
				if( !in_array( $cat_url, [$this->site . '/catalog/kvadrocikly/', $this->site . '/catalog/ebikes/'])
						AND
					( stripos( $_name, 'motax' ) === false AND mb_stripos( $_name, 'мотах' ) === false ) ) 
				{
					$this->j('Пропускаем ' .  $_name, 0);
					continue;
					 
				}
				
				$product['manufacturer'] = 'Motax'; 
				
				$product['link'] = $this->site . pq('.product-card-inner>a', $product_item)->attr('href');
				$this->j($product['link'], 0);
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				if( $http_response_header[0] == 'HTTP/1.1 500 Internal Server Error' ){
					$good_doc->unloadDocument();
					continue;
				}
				$price = intval(preg_replace('/\D/', '', pq('.product-price-current')->text()));
				
				$product['price'] = $price;
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'], 0);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				
				// $product['manufacturer'] = 'Rockot';
				$product['name'] = pq('.product-header h1')->text();
				
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				
				if ( strpos($product['name'], 'Motax') !== false ) {
					$product['manufacturer'] = 'Motax';
				}
				// $product['stock_status'] = pq('.pcard-stock')->hasClass('empty')? 6 : 7;
				
				// $product['stock'] = $product['stock_status'] == 7 ? 1 : 0;
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('.text-wrap[itemprop="description"] p');
				
				$product['description'] = $description->html();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.product-gallery-large a.product-gallery-large-img-wrap') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('href');
				}
				
				$product['img'] = array_unique($product['img']);
				
				if(!count($product['img'])) {
					$this->j('нет картинки - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
				}
				$product['category'] = $category = pq('.bx-breadcrumb .bx-breadcrumb-item a:last [itemprop="name"]')->text();
				// $this->j($product);continue;
				// поиск атрибутов
				$props_aliases = [
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Объем двигателя'=>'Рабочий объём двигателя, см3',
					'Рабочий объем, куб.см'=>'Рабочий объём двигателя, см3',
					'Объём, см.куб'=>'Рабочий объём двигателя, см3',
					'Объём цилиндров рабочий, см. куб.'=>'Рабочий объём двигателя, см3',
					'Рабочий объем двигателя, (см³).'=>'Рабочий объём двигателя, см3',
					'Объем двигателя, куб.см'=>'Рабочий объём двигателя, см3',
					'Объем двигателя (см3)'=>'Рабочий объём двигателя, см3',
					'Вес самой лодки, кг'=>'Вес (кг)',
					'Сухой вес, кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Полная масса, кг'=>'Вес (кг)',
					'Вес модели (кг)'=>'Вес (кг)',
					'Вес'=>'Вес (кг)',
					'Вес, (кг)'=>'Вес (кг)',
					'Охлаждение двигателя'=>'Охлаждение',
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
					'Мощность'=>'Мощность мотора, л.с.',
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Мощность двигателя'=>'Мощность мотора, л.с.',
					'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
					'Управление'=>'Система управления',
					'Тип управления'=>'Система управления',
					'Высота транца, (мм)'=>'Высота транца, мм',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('#product-specs li.product-item-detail-properties-item');
				
				if(!$_props->length) {
					foreach(pq('script') as $script) {
						$matches = [];
						// if ( preg_match('/JCCatalogElement\((.*)\);/', pq($script)->text(), $matches) ) {
						if ( preg_match_all("/DISPLAY_PROPERTIES':'([^']*)'/s", pq($script)->text(), $matches) ) {
							// $this->j(json_decode($matches[1]));
							// $this->j(stripslashes(str_replace('\n', "\n", $matches[1][ count($matches[1]) - 1 ])));
							pq('#product-specs')->append(stripslashes(str_replace('\n', "\n", $matches[1][ count($matches[1]) - 1 ])));
							$_props = pq('#product-specs li.product-item-detail-properties-item');
							break;
						}
					}
				}
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('[itemprop="name"]')->text(),
					pq($prop)->find('[itemprop="value"]')->text()
					];
				}
				// $this->j($_props->__toString());
				// $product['engine_type'] = null;
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					$prop_val = trim($prop[1]);
					
					if($prop_name == 'Артикул') {
						$product['sku'] = $product['model'] = $prop_val;
						continue;
					}
					if($prop_name == 'Мощность мотора, л.с.') {
						if(strpos($prop_val, 'л.с.') === false ) {
							$prop_name = 'Мощность мотора, W';
						}
						// continue;
					}
					// if($prop_name == 'Бренд') {
						// continue;
					// }
					if($prop_name == 'Зажигание') {
						$product['engine'] = $prop_val;
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;
								
				
				switch($category) {
				
					case ('Багги') :
						$product['vendor_category'][] = 'Квадроциклы@@Багги';
						// if(isset($product['manufacturer'])) {
							// $product['vendor_category'][] = 'Квадроциклы@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						// }
						break;
				
					case ('Миникросс') :
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Кроссовые';
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Мотоциклы') :
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						}
						else {
							$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы';
						}
						break;
				
					case ('Взрослые') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы';
						}
						break;
				
					case ('Мотобуксировщики') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки';
						}
						break;
				
					case ('Снегоуборщики') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Садовая техника@@Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Садовая техника@@Снегоуборщики';
						}
						break;
				
					case ('Снегоходы') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мототехника@@Снегоходы@@Снегоходы ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Мототехника@@Снегоходы';
						}
						break;
				
					case ('Зимняя техника') :
						
						if( strpos($product['name'], 'Снегоход' ) !== false) {
							if(isset($product['manufacturer'])) {
								$product['vendor_category'][] = 'Мототехника@@Снегоходы@@Снегоходы ' . $product['manufacturer'];
							} else {
								$product['vendor_category'][] = 'Мототехника@@Снегоходы';
							}
							break;
						}
							
					case ('Электровелосипеды') :
						$product['vendor_category'][] = 'Электровелосипеды';
						// $product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						break;
				
					case ('Лодочные моторы') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Лодочные моторы';
						}
						break;
				
					case ('Лодки') :
						
						// if(isset($product['manufacturer'])) {
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ';
						// } else {
							// $product['vendor_category'][] = 'Лодочные моторы';
						// }
						break;
				
					case ('Квадроциклы для взрослых') :
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Взрослые';
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Детские квадроциклы') :
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Детские';
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Подростковые квадроциклы') :
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Подростковые';
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
						}
						break;
				
					case ('Квадроциклы') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы';
						}
						break;
				
					case ('Бензиновые') :
						if(strpos($product['name'], 'Квадроцикл') !== false) {
							if(isset($product['manufacturer'])) {
								$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
							} else {
								$product['vendor_category'][] = 'Мототехника@@Квадроциклы';
							}
							break;
						}				
					
					case ('10 лет') :
						if(strpos($product['name'], 'Квадроцикл') !== false) {
							if(isset($product['manufacturer'])) {
								$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
							} else {
								$product['vendor_category'][] = 'Мототехника@@Квадроциклы';
							}
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Детские';
							break;
						}				
				}
				
				if ( strpos($category, 'Квадроциклы') !== false ) {
					if(isset($product['props']['Тип двигателя']) && $product['props']['Тип двигателя'][1] = 'Электрический') {
						$product['vendor_category'][] = 'Электротранспорт@@Электроквадроциклы';
					}
				}
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}
				if(isset($product['engine']) && $product['engine'] == 'CDI-микрокомпьютер') {
					$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
				}
				
				// $this->j($product);
				
				$good_doc->unloadDocument();
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
			}
			// j('ищем другую страницу',0);
			$next_page = $doc->find('.page-link.-next');
			if($next_page->length){
				$href = $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new MotaxParser('motax.ru', 'https://motax.ru');
	
	$Parser->exec();
