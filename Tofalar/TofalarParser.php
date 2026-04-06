<?php
	
	require '../Parser.php';
	
	class TofalarParser extends Parser {
		private $props = [];
		
		public function grab(){

			$needle_cats = [
			
			'/catalog/electrotransport',
			'/catalog/mototehnika',
			'/catalog/snegohodi',
			'/catalog/motobuksirovshik',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('#products .item-content a') as $product_item) {
				
				$product = [];
				
				$product['link'] = $this->site . pq($product_item)->attr('href');
				
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = intval(pq('meta[itemprop="price"]')->attr('content'));
				
				$product['price'] = preg_replace('/[\D]/', '', $price);
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$category = trim(pq('li.cat-item a.active')->text());
				foreach(pq('script') as $script) {
					$script_lines = explode("\n", pq($script)->text());
					// $script_lines = pq($script)->text();
					foreach($script_lines as $script_line) {
						if(strpos($script_line, 'var catId') !== false) {
							list($_null_value, $category) = explode(' = ', $script_line);
							break 2;
						}
					}
				}
				$category = trim(str_replace(['"',';'], '', $category));
				
				$product['manufacturer'] = 'Тофалар';
				$product['name'] = $product['model'] = $product['sku'] = trim(pq('.breadcrumb-item:last')->text());
				
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | Цена, характеристики, описание, отзывы';
				$product['h1'] = $product['name'];
				
				// $product['stock_status'] = pq('.pcard-stock')->hasClass('empty')? 6 : 7;
				
				$product['stock'] = 1;
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('.accordion .content')->html();
				
				$product['description'] = $description;
				
				$product['description'] .= '<H3>Технические характеристики</H3>' . pq('#tab-description')->html();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.image-list .image-item img') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $this->site . str_replace(' ', '%20', pq($img)->attr('src'));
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
					'Объем двигателя, куб.см'=>'Рабочий объём двигателя, см3',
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
					'Мощность'=>'Мощность мотора, л.с.',
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
					'Управление'=>'Система управления',
					'Тип управления'=>'Система управления',
					'Высота транца, (мм)'=>'Высота транца, мм',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('#tab-description span');
				foreach($_props as $key => $prop) {
					// $_props = explode(':', )
					$props[$key] = [
					pq($prop)->find('td:eq(0)')->text(),
					pq($prop)->find('td:eq(1)')->text()
					];
				}
				
				$product['engine_type'] = null;
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);	
					$prop_val = trim($prop[1]);
					
					$this->props[] = $prop_name;
					$this->props = array_unique($this->props);
					continue;
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if($prop_name == 'Тип двигателя/охлаждение') {
						list($engine_type, $cooling_type) = explode('/', $prop_val);
						$product['props'][]  = ['Тип двигателя', $engine_type];
						$product['props'][]  = ['Охлаждение', $cooling_type];
						$product['engine_type'] = $engine_type;
						continue;
					}
					
					if($prop_name == 'Код товара') {
						$product['sku'] = $product['model'] = $prop_val;
					}
					if($prop_name == 'Тип') {
						$category = $prop_val;
						continue;
					}
					if($prop_name == 'Бренд') {
						continue;
					}
					if($prop_name == 'Зажигание') {
						$product['engine'] = $prop_val;
					}
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);
				// continue;
								
				
				switch($category) {
				
					case ('motobuksirovshik') :
						$product["name"] = 'Мотобуксировщик ' . $product["name"];
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'];
						$product['price'] += 7000;
						break;
				
					case ('mototehnika') :
						$product["name"] = 'Мотовездеход ' . $product["manufacturer"];
						if( strpos($product['description'], 'ladoga trophy') !== false ) {
							$product["name"] = $product["name"] . ' ' . 'ladoga trophy';
						}
						$product['vendor_category'][] = 'Мототехника@@Мотовездеходы@@Мотовездеходы ' . $product['manufacturer'];
						$product['price'] += 10000;
						break;
				
					case ('snegohodi') :
						$product["name"] = 'Снегоход ' . $product["manufacturer"] . ' ' . $product["name"];
						$product['vendor_category'][] = 'Мототехника@@Снегоходы@@Снегоходы ' . $product['manufacturer'];break;
				
					case ('electrotransport') :
						$is_iScooter = strpos($product['name'], 'Электроскутер') !== false;
						// $this->j($is_iScooter);
						if( $is_iScooter ) {
							$product['vendor_category'][] = 'Электротранспорт@@Электроскутеры@@Электроскутеры ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Электротранспорт@@Электробуксировщики@@Электробуксировщики ' . $product['manufacturer'];
						}
						$product['price'] += 7000;
						break;
				
					case ('Квадроциклы') :
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
						break;
				
				}
				
				if(isset($product['engine']) && $product['engine'] == 'CDI-микрокомпьютер') {
					$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
				}
				
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' | цена, характеристики, описание, отзывы';
// $this->j($product);
								
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}
				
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
	
	$Parser = new TofalarParser('tofalar.ru', 'https://tofalar.ru');
	
	$Parser->exec();
