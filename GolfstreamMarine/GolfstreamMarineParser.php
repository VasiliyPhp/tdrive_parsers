<?php
	
	require '../Parser.php';
	
	class GolfstreamMarineParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			
			'/catalog/motory_golfstream/',
			'/catalog/motory_Parsun/',
			'/catalog/lodki_golfstream/',
			
			// '/catalog/vodometnye_motory_i_lodki_golfstream/',
			];
			$cats = [];
			foreach($needle_cats as $cat) {
				
				sleep(1);
				
				$doc = phpQuery::newDocumentHtml(file_get_contents($this->site . $cat));
				
				foreach(pq('.section-compact-list__info a ') as $tmp) {
					
					$cats[] = pq($tmp)->attr('href');
				
				}
				
				$doc->unloadDocument();
				sleep(1);
			}
			
			foreach($cats as $cat) {
				
				sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url, 0);
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq('.catalog_block .item-title a')->__toString());
			
			foreach(pq('.catalog_block .item_info') as $product_item) {
				sleep(1);
				$product = [];
				$product['link'] = $this->site . pq('.item-title a', $product_item)->attr('href');
				
				$this->j($product['link'], 0);
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['price'] = pq('[itemprop="highPrice"]')->attr('content') ? pq('[itemprop="highPrice"]')->attr('content') : pq('[itemprop="price"]')->attr('content');
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name'] = pq('#pagetitle')->text();
				$product['model'] = $product['name'];
				$product['h1'] = $product['name'];
	
				$product['title'] = 'Купить ' . $product['name']  . ' | цена, характеристики, описание, отзывы';
							
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				pq('.content[itemprop="description"] .ordered-block__spoiler')->remove();
				$description = pq('.content[itemprop="description"] .ordered-block__text')->html();
				
				$product['description'] = $description;
				
				$product = array_map('trim', $product);
				// j($product,0);continue;
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.product-detail-gallery__container [id^=photo-] a[data-fancybox="gallery"]') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					if( pq($img)->attr('href') == '/bitrix/templates/aspro_max/images/svg/noimage_product.svg' ) {
						continue;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('href');
				}
				$product['tag'] = [];
				$product['img'] = array_unique($product['img']);
				
				if(!count($product['img']) ) {
					$this->j( 'нет картинок - ' . $product['link'], 0);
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
					'Вес самой лодки, кг'=>'Вес (кг)',
					'Сухой вес, кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Полная масса, кг'=>'Вес (кг)',
					'Вес'=>'Вес (кг)',
					'Система охлаждения'=>'Охлаждение',
					'Система запуска'=>'Запуск двигателя',
					'Запуск'=>'Запуск двигателя',
					'Система зажигания'=>'Зажигание',
					'Кол-во цилиндров'=>'Количество цилиндров',
					'Кол-во цилиндров, шт.'=>'Количество цилиндров',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальное количество оборотов'=>'Максимальные обороты двигателя, об/мин',
					'Макс. обороты'=>'Максимальные обороты двигателя, об/мин',
					'Максимальная мощность, л.с. (кВт)'=>'Мощность мотора, л.с.', // для лодок
					'Максимальная мощность мотора, л.с'=>'Мощность мотора, л.с.', // для лодок
					'Мощность, л.с./кВт'=>'Мощность мотора, л.с.',
					'Мощность'=>'Мощность мотора, л.с.',
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Управление'=>'Система управления',
					'Тип управления'=>'Система управления',
					'Высота транца, (мм)'=>'Высота транца, мм',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('.properties-group__item');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('[itemprop="name"]')->text(),
					pq($prop)->find('[itemprop="value"')->text()
					];
				}
				
				
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					$prop_val = trim($prop[1]);
					$product['props'][$prop_name] = [$prop_name, $prop_val];
					if($prop_name == 'Длина, см') {
						$product['length'] = $prop_val;
					}
					if($prop_name == 'Максимальная мощность мотора, л.с.') {
						$product['max_power'] = $prop_val;
					}
				}
				
				// continue;
				$product['tag'][] = isset( $product['props']['Тип двигателя'] ) ? $product['props']['Тип двигателя'][1] : null;
				$product['tag'][] = isset( $product['props']['Длина, см'] ) ? $product['props']['Длина, см'][1] . ' см' : null;
				$product['tag'][] = isset( $product['props']['Мощность мотора, л.с.'] )? $product['props']['Мощность мотора, л.с.'][1] . ' л.с.' : null;
				$product['tag'] = array_filter($product['tag']);
				
				$orig_category = trim(pq('.breadcrumbs__link:last ')->text());
				
				// $this->j($product,0);
				
				switch($orig_category) {
					
					case ('Двухтактные моторы GOLFSTREAM') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
						break;
				
					case ('Четырехтактные моторы GOLFSTREAM') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
						break;
				
					case ('Моторы EFI (инжекторные) GOLFSTREAM') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';

						break;
				
					case ('Водометные моторы и насадки GOLFSTREAM') : 
						$product['manufacturer'] = 'Golfstream';
						if( strpos($product['name'], 'Мотор лодочный') === 0 ){
							$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
							$product['vendor_category'][] = 'Лодочные моторы@@Водометные моторы';
						}
						else{
							$product['vendor_category'][] = 'Лодочные моторы@@Водометные насадки';
						}
						break;
				
					case ('Двухтактные моторы PARSUN') :
						$product['manufacturer'] = 'Parsun';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
						break;
				
					case ('Четырехтактные моторы PARSUN') :
						$product['manufacturer'] = 'Parsun';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
						break;
				
					case ('Моторы EFI (инжекторные) PARSUN') :
						$product['manufacturer'] = 'Parsun';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
						break;
				
					case ('Гребные лодки') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Гребные лодки';
						break;
				
					case ('Легкие моторные лодки') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						break;
				
					case ('Моторные лодки с НДНД (надувное дно)') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки с надувным дном';
						break;
				
					case ('Лодки JET (для водометных моторов)') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Под водомет';
						break;
				
					case ('Моторные пайольные лодки') :
						$product['manufacturer'] = 'Golfstream';
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Пайольные';
						break;
				
				}
				
				if(strpos($product['name'], 'с фальшбортом') !== false){
					
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@С фальшбортом';
					
				}
				
				if(isset($product['length'])) {
					
					if( $product['length'] >= 300 && $product['length'] <= 350 ) {
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@от 3 до 3,5 м';
					}
				
					if( $product['length'] >= 360 && $product['length'] <= 390 ) {
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@от 3.6 до 3.9 м';
					}
				
					if( $product['length'] >= 400 && $product['length'] <= 500 ) {
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@от 4 до 5 м';
					}
				
				}
				if(isset($product['max_power'])) {
					
					if($product['max_power'] <= 15 ){
						$product['vendor_category'][] = 'Лодочные моторы@@Лодки ПВХ@@Под мотор 9,9 л/с';
					}
				
				}
				
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}
				
				// $this->j($product);continue;
				
				$good_doc->unloadDocument();
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
			}
			// j('ищем другую страницу',0);
			$next_page = $doc->find('li.flex-nav-next a.flex-next');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new GolfstreamMarineParser('golfstream-marine.ru', 'https://golfstream-marine.ru');
	
	$Parser->exec();
