<?php
	
	require '../Parser.php';
	
	class XRiverParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/cat/boats/rocky/',
			'/cat/boats/agent/',
			'/cat/boats/grace/'
			];
			
			foreach($needle_cats as $cat) {
			
				// sleep(1);
				// echo file_get_contents('https://x-river.ru'); die;
				$this->get_content($this->site . $cat);
				}
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url,0);
				
			$content = file_get_contents($cat_url);
			$content = preg_replace('/<head.*<\/head>/mis', '', $content);
			$doc = phpQuery::newDocumentHtml($content);
			// echo pq('.tt-product-listing .tt-product .tt-title>a'); die;
			foreach(pq('.tt-product-listing .tt-product .tt-title>a') as $link) {
				// sleep(1);
				$product = [];	
				$product['link'] = $this->site . pq($link)->attr('href');
				// $product['link'] = 'https://x-river.ru/cat/boats/rocky/rocky-355/';
				$this->j($product['link'],0);
				$content = file_get_contents($product['link']);
				$content = preg_replace('/<head.*<\/head>/mis', '', $content);
				$good_doc = phpQuery::newDocumentHtml($content );
				// $this->j($good_doc->__toString());
				
				$price = pq('.tt-product-single-info .product-card__price .item-price')->text();
				$product['price'] = intval(preg_replace('/\D/', '', $price));
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name']  = pq('h1.tt-title')->text();
				$product['h1'] = $product['name'];
				$product['model'] = $product['sku'] = $product['name'];
				$product['name'] = 'Надувная лодка ' . $product['name'];
				pq('.tt-breadcrumb li>a:last')->remove();
				$product['category'] = $category = pq('.tt-breadcrumb li>a:last')->text();
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				$description = pq('.tt-review')->next();
				// foreach( $description as $_a ) {
					// pq($_a)->replaceWith(pq($_a)->text());
				// }
				foreach( pq('a', $description) as $_a ) {
					pq( $_a )->replaceWith( pq($_a)->text() );
				}
				foreach( pq('p', $description)  as $_p) {
					if( strpos(pq($_p)->text(), 'Техническая информация') !== false ) {
						$props = pq($_p)->remove();
					}
				}
				
				$product['description'] = $description->html();
				
				foreach(pq('.tt-collapse-block .tt-item') as $collapse_item) {
					
					if(pq('.tt-collapse-title', $collapse_item)->text() == 'Техническая информация') {
						$props = pq('.tt-collapse-content', $collapse_item);
					}
					
					if( in_array(trim(pq('.tt-collapse-title', $collapse_item)->text()), ['Видео', 'Техническая информация', 'Отзывы']) ) {
						continue;
					}
					foreach( pq('a', $collapse_item) as $_a ) {
						pq( $_a )->replaceWith( pq($_a)->text() );
					}
					foreach( pq('img', $collapse_item) as $_img ) {
						pq( $_img)->replaceWith( '' );
					}
					$product['description'] .= sprintf('<h3>%s</h3><p>%s</p>', pq('.tt-collapse-title', $collapse_item), pq('.tt-collapse-content', $collapse_item));
					
				}
				
				
				$product['manufacturer'] = 'X-RIVER';
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#smallGallery a[data-image]') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					$product['img'][] = $this->site . pq($img)->attr('data-image');
					$product['img'] = array_unique($product['img']);
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				$product['mod'] = [];
				// $this->j($product);continue;
				foreach( pq('.tt-swatches-container .tt-title-options') as $options ) {
					// echo  trim(pq($options)->text()); die;
					if( trim(pq($options)->text()) != 'Цвет:' ) {
						continue;
					}
					$options = pq($options)->next();
					foreach( pq('[name="modif_param"]', $options ) as $option ) {
						$id = pq($option)->attr('id');
						// echo pq($option);die;
						$product['mod'][] = [
							'price' => intval(preg_replace('/\D/', '', pq($option)->attr('data-price'))),
							'name' => $product['name'] . ' ' . pq("[for=$id] span")->removeClass('options-color')->attr('class'),
							'img' => $this->site . pq($option)->attr('data-image-large')
						];
					}
				}
				
				// $this->j($product);continue;
				// поиск атрибутов
				$props_aliases = [
					'Вес лодки (шкуры), кг'=>'Вес (кг)',
					'Вес лодки, кг'=>'Вес (кг)',
					'Вес лодки (кг)'=>'Вес (кг)',
					'Вес (комплект), кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Высота транца, мм (+/-)'=>'Высота транца, мм',
					'Высота транца(мм)'=>'Высота транца, мм',
					'Высота от пола до верха банки (мм)'=>'Высота от пола до банки(мм)',
					'Грузоподъемность (кг)'=>'Грузоподъемность, кг',
					'Грузо-подъемность, кг'=>'Грузоподъемность, кг',
					'Диаметр баллона (мм)'=>'Диаметр баллона, см',
					'Диаметр борта, м'=>'Диаметр борта (см)',
					'Длина (мм)'=>'Длина, см',
					'Длина кокпита (мм)'=>'Длина кокпита, см',
					'Длина кокпита, м'=>'Длина кокпита, см',
					'Длина лодки (см)'=>'Длина, см',
					'Длина, м'=>'Длина, см',
					'Количество отсеков, шт.'=>'Количество отсеков',
					'Мощность мотора рекомендуемая'=>'Мощность мотора, л.с.',
					'Максимальная мощность мотора л.с.'=>'Мощность мотора, л.с.',
					'Масса лодки в комплекте, кг'=>'Вес (кг)',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность двигателя, л.с.(max)'=>'Мощность мотора, л.с.',
					'Макс мощность ПЛМ, л.с.'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность мотора мах.'=>'Мощность мотора, л.с.',
					'Кол-во пассажиров'=>'Пассажировместимость',
					'Пассажировместимость (чел)'=>'Пассажировместимость',
					'Пассажировместимость, чел.'=>'Пассажировместимость',
					'Вместимость, чел.'=>'Пассажировместимость',
					'Плотность дна (Drop Stitch), гр/м2'=>'Плотность дна, гр/м2',
					'Плотность ткани, г./м.кв.'=>'Плотность ткани (гр/м2)',
					'Плотность ткани'=>'Плотность ткани (гр/м2)',
					'Плотность ткани, г/м2'=>'Плотность ткани (гр/м2)',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Рекомендуемая мощность мотора (л.с.)'=>'Мощность мотора рекомендуемая',
					'Тип дна'=>'Тип днища',
					'Тип пола'=>'Тип днища',
					'Толщина транца (мм)'=>'Толщина транца, мм',
					'Толщина транца мм'=>'Толщина транца, мм',
					'Ширина (мм)'=>'Ширина, см',
					'Ширина Кокпита (мм)'=>'Ширина кокпита, см',
					'Ширина кокпита (мм)'=>'Ширина кокпита, см',
					'Ширина кокпита, м'=>'Ширина кокпита, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Ширина,м'=>'Ширина, см',
					
				];
				
				$product['props'] = [];
				$props = $props instanceof phpQueryObject ? pq('tr', $props) : [];
				foreach($props as $prop) {
					$prop_name = trim(pq('td:eq(0)', $prop)->text());
					$prop_val = trim(pq('td:eq(1)', $prop)->text());
					if(!$prop_val || $prop_val == '-' ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					if( in_array($prop_name, [
					'Вес лодки в снаряженном виде, кг',
					'Накладка на транце под мотор',
					'Диаметр баллона, см',
					'Транец: фанера, ламинированная ПВХ окантованная профилем',
					'Транец: фанера, ламинированная пвх, окантованная профилем',
					'Плотность ткани киля г/м2',
					'Тип швов',
					'Осадка, см',
					'Размер свернутой лодки (шкуры), см',
					'Высота банки (см)',
					'Мощность мотора рекомендуемая',
					'Макс. высота волны, м',
					'Высота от пола до верха банки в центре лодки (мм)',
					'Носовой рым-ручка',
					'Боковой рым-полукольцо, 2 шт.',
					'Ручки в лодке',
					'Дополнительная защита мембраны дна по килю',
					'Сливной клапан',
					'Форма буля',
					'Размер сумки с лодкой (мм)',
					'Ручки на булях для переноски',
					'Интерцептор',
					'Комингсы (брызгозащит.)',
					'Ручки для пассажиров в лодке',
					'Ручки на булях для переноски',
					'Размеры носовой горизонтальной площадки в форме трапеции максимальные, см',
					'Килеватость днища на транце, гр',
					'Килеватость днища на миделе, гр',
					'Высота борта в кокпите, см','Наибольшая ширина(корпус), см','Длина (корпус), см','Стрингер, см','Крепление сидений лик-трос','Объем баллона, м3','Макс вес ПЛМ, кг','Наличие кильсона','Мощность ПЛМ л.с.(рекомендуемая)','Длина (корпус), см', 'Длина кокпита (максимально) (мм)', 'Длина кокпита (минимально) (мм)', 'Ширина кокпита (максимально) (мм)', 'Ширина кокпита (минимально) (мм)']) ) {
						continue;
					}
					if( in_array($prop_name, ['Диаметр баллона, см', 'Диаметр борта (см)', 'Длина, см','Ширина, см', 'Длина кокпита, см', 'Ширина кокпита, см']) ) {
						$prop_val = floatval(str_replace(',','.',$prop_val)) / 10;
					}
					
					if( $prop_name == 'Бренд' ) {
						$product['manufacturer'] = $prop_val;
						continue;
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				

				// $this->j($product);continue;
				$col_props = array_column($product['props'], 1, 0);
				$vendor_category = 'Лодки и катера@@Лодки ПВХ';
				
				if( isset($product['category']) ) {
					$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer']. '@@Серия ' . $product['category'];
				}
				
				if( !isset($col_props['Мощность мотора, л.с.']) ){
					$product['vendor_category'][] = $vendor_category . '@@Гребные лодки';
				}
				
				if( strpos($product['name'], 'фальшборт') !== false ){
					$product['vendor_category'][] = $vendor_category . '@@С фальшбортом';
				}
				
				if( strpos($product['category'], 'Rocky') !== false ){
					$product['vendor_category'][] = $vendor_category . '@@Лодки с надувным дном';
				}
				
				// if( strpos($product['category'], 'Килевые') !== false ){
					// $product['vendor_category'][] = $vendor_category . '@@Килевые';
				// }
				
				// if( strpos($product['category'], 'жестким дном') !== false ){
					// $product['vendor_category'][] = $vendor_category . '@@Пайольные';
				// }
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
				}
				
				if( isset($col_props['Мощность мотора, л.с.']) ) {
					switch($col_props['Мощность мотора, л.с.']) {
						case '15' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 15 л/с';
							break;
							
						case '9,8' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
						case '9.8' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
						case '9,9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
						case '9.9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
						case '5' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 5 л/с';
							break;
							
					}
				}
				// $this->j($product);
				$good_doc->unloadDocument();
				$products = [];
				if(count($product['mod'])) {
					foreach ( $product['mod'] as $prod_mod ) {
						$product['price'] = $prod_mod['price'] ?? $product['price'];
						$product['name'] = $prod_mod['name'] ?? $product['name'];
						$product['h1'] = $prod_mod['name'] ?? $product['name'];
						$product['title'] = $prod_mod['name'] ?? $product['name'];
						$product['title'] = 'Купить ' . $product['title']  . ' в Новосибирске. Цена, характеристики, описание, отзывы';
						$product['img'][0] = $prod_mod['img'] ?? $product['img'][0];
						$products[] = $product;
						
					}
				}
				else {
					$products[] = $product;
				}
				// $this->j($products);
				foreach($products as $_prods ){
					$goods = [];
					if(file_exists(static::CACHE_FILE)){
						$goods = unserialize(file_get_contents(static::CACHE_FILE));
					}
					
					$goods[] = $_prods;
					file_put_contents(static::CACHE_FILE, serialize($goods));
				
				}
			}
			
			// $this->j(pq('.pagination ')->html(),0);
			
			$next_page = $doc->find('.pagination a.inline-link:last');
			if($next_page->length && $next_page->text() == '→' ){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new XRiverParser('x-river.ru', 'https://x-river.ru');
	
	$Parser->exec();
