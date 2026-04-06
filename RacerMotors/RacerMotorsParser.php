<?php
	
	require '../Parser.php';
	
	class RacerMotorsParser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/catalog/mototsikly/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content_product($product_url){
		
			$product = [];
				
			$product['link'] = $product_url;
			$this->j($product['link'], 0);
			$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				
			$offers = pq('[itemprop="offers"]');
			
			if( $offers->length > 1 ) {
				if ( strpos($product['link'], '?pid=') === false ) {
					
					foreach($offers as $offer){
						$this->j(pq('[itemprop="url"]', $offer)->attr('href'),0);
						$this->get_content_product ($this->site . pq('[itemprop="url"]', $offer)->attr('href'));
						
					}
					$good_doc->unloadDocument();
					return;
				}
			}
			// $this->j($good_doc->__toString());
			
			$price = pq('.catalog-detail .price-current')->text();
			
			$product['price'] = preg_replace('/[\D]/', '', $price);
			
			if(!$product['price']) {
				$this->j('нет цены - ' . $product['link'], 0);
				$good_doc->unloadDocument();
				return;
			
			}
			
			
			$product['manufacturer'] = 'Racer';
			// $product['model'] = pq('h1.us-main-shop-title')->text();
			$product['name'] = trim(pq('h1.h1')->text());
			
			if(strpos($product['name'], 'Мотоцикл') === false) {
				$product['name'] = 'Мотоцикл ' . $product['name'];
			}
			
			$product['h1'] = $product['name'];
			$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
			$product['stock'] = 1;
			$product['vendor'] = $this->vendor;
			
			$product['description'] = '';
			
			$product = array_map('trim', $product);
			
			$product['img'] = [];
			
			$count_imgs = 0;
			foreach(pq('.catalog-detail-media-lg [itemprop="image"]') as $img)	{

				if( ++$count_imgs > 10 ){
					break;
				}
				
				$product['img'][] = $this->site . pq($img)->attr('content');
			}
			
			$product['img'] = array_unique($product['img']);
			
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
			
			// поиск атрибутов
			$props_aliases = [
				'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
				'Объем двигателя'=>'Рабочий объём двигателя, см3',
				'Рабочий объем, куб.см'=>'Рабочий объём двигателя, см3',
				'Объём, см.куб'=>'Рабочий объём двигателя, см3',
				'Объём цилиндров рабочий, см. куб.'=>'Рабочий объём двигателя, см3',
				'Рабочий объем двигателя, (см³).'=>'Рабочий объём двигателя, см3',
				'Объем двигателя, см3'=>'Рабочий объём двигателя, см3',
				'Вес самой лодки, кг'=>'Вес (кг)',
				'Сухой вес, кг'=>'Вес (кг)',
				'Вес, кг'=>'Вес (кг)',
				'Полная масса, кг'=>'Вес (кг)',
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
				'Мощность двигателя, л.с'=>'Мощность мотора, л.с.',
				'Мощность'=>'Мощность мотора, л.с.',
				'Мощность, л.с'=>'Мощность мотора, л.с.',
				'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
				'Управление'=>'Система управления',
				'Тип управления'=>'Система управления',
				'Высота транца, (мм)'=>'Высота транца, мм',
			];
			
			$product['props'] = [];
			$props = [];
			
			$_props = pq('.catalog-detail-prop-list-li');
			foreach($_props as $key => $prop) {
				$props[$key] = [
				pq($prop)->find('.catalog-detail-prop-list-li-name')->text(),
				pq($prop)->find('.catalog-detail-prop-list-li-value')->text()
				];
			}
			
			$product['engine_type'] = null;
			foreach($props as $prop) {
				
				$prop_name = trim($prop[0]);
				$prop_name = $props_aliases[$prop_name] ?? $prop_name;
				$prop_val = trim($prop[1]);
				if($prop_name == 'Тип двигателя/охлаждение') {
					list($engine_type, $cooling_type) = explode('/', $prop_val);
					$product['props'][]  = ['Тип двигателя', $engine_type];
					$product['props'][]  = ['Охлаждение', $cooling_type];
					$product['engine_type'] = $engine_type;
					continue;
				}
				
				if($prop_name == 'Рабочий объём двигателя, см3') {
					$prop_val = (float)str_replace(',', '.', $prop_val);
				}
				if($prop_name == 'Мощность мотора, л.с.') {
					list($prop_val, $null) = explode('(', $prop_val);
					$prop_val = (float)str_replace(',', '.', trim($prop_val));
					$product['max_power'] = $prop_val;
				}
				if($prop_name == 'Архивная модель') {
					continue;
				}
				if($prop_name == 'Артикул') {
					$product['sku'] = $product['model'] = $prop_val;
					continue;
				}
				$product['props'][] = [$prop_name, $prop_val];
			}
			
							
			$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
			$orig_cat = trim(pq('[itemprop="category"]')->attr('content'));
			
			// var_dump("-$orig_cat-" . ' == Мотоциклы/Кросс');
			switch($orig_cat) {
				
				case ('Мотоциклы/Дорожные') :
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Дорожные';
					break;
			
				case ('Мотоциклы/Эндуро') :
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Эндуро';
					break;
			
				case ('Мотоциклы/Питбайки') :
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Питбайки';
					break;
			
				case ('Мотоциклы/Грузовой') :
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Грузовые';
					break;
			
				case ('Мотоциклы/Кросс') :
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Кроссовые';
					break;
			
			}
			
			// $this->j($product);
			
			$good_doc->unloadDocument();
			// $this->j($product);
			$goods = [];
			if(file_exists(static::CACHE_FILE)){
				$goods = unserialize(file_get_contents(static::CACHE_FILE));
			}
			
			$goods[] = $product;
			file_put_contents(static::CACHE_FILE, serialize($goods));
		
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('.cardCatalog__btn-link') as $product_item) {
				
				sleep(1);
				
				$this->get_content_product($this->site . pq($product_item)->attr('href'));
			}
			// j('ищем другую страницу',0);
			// $next_page = $doc->find('.page-link.-next');
			// if($next_page->length){
				// $href = $next_page->attr('href');
				// $doc->unloadDocument();
				// Parser::j('Следующая страница - ' . $href, 0);
				// $this->get_content($href);
			// }
				// $this->j($product);
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new RacerMotorsParser('racer-motors.ru', 'https://racer-motors.ru');
	
	$Parser->exec();
