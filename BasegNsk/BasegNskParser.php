<?php
	
	require '../Parser.php';

	class BasegNskParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/kofry.html',
			'/odezhda-baseg.html',
			'/voda.html',
			'/turizm.html',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content([$this->site . $cat, '']);
				}
			
		}
		
		private function get_content ($cat_array) {
			list($cat_url, $cat_name) = $cat_array;
			// $this->j('категория ' . $cat_url, 0);
			$content = file_get_contents($cat_url);
				
			$doc = phpQuery::newDocumentHtml($content);
			
			$cats = [];
			$cat_aliases = [
				'Туризм' => 'Товары для туризма',
				'Спальники' => 'Спальные мешки',
			];
			
			$base_cat = $cat_name ? $cat_name : trim(pq('h1')->text());
			// $this->j($cat_url,0);
			$base_cat = $cat_aliases[$base_cat] ?? $base_cat;
			// $this->j($base_cat, 0);
			foreach( pq('.jshop_list_category .category a.product_link') as $cat ) {
				
				$_t_cat = trim(pq($cat)->text());
				$this->j($base_cat, 0);
				$_t_cat = $cat_aliases[$_t_cat] ?? $_t_cat;
				if( $base_cat ) {
					
					$cat_name = $base_cat . '@@' . $_t_cat;
				}
				else {	
					// $this->j('путая категория ' . $cat_name, 0);
					$cat_name = $_t_cat;
				}
				$cats[] = [ $this->site . pq($cat)->attr('href'),  $cat_name];
			}
			
			if( count($cats) ) {
				$doc->unloadDocument();
				array_map([__CLASS__, 'get_content'], $cats);
				return;
			}
			if(!$cat_name) {
				// $this->j($cat_array);
			}
			foreach(pq('.jshop_list_product .block_product .name>a ') as $link) {
// continue;
				// sleep(1);
				if(pq($link)->parent()->parent()->find('.not_available')->length) {
					continue;
				}
				$product = [];	
				
				// if( !pq('.shop_item_price', $link)->length/*  && strpos(pq($link)->html(), 'Внимание! Цена по запросу.') === false   */) {
					// continue;
				// }
				$product['category'] = $cat_name;
				$product['link'] = $this->site . pq($link)->attr('href');
				$this->j($product['link'], 0);
			// continue;
			// echo file_get_contents($product['link']); die;
				$content = file_get_contents($product['link']);
				$good_doc = phpQuery::newDocumentHtml($content );

				// $this->j($good_doc->__toString());
				$product['name'] = htmlspecialchars(trim(preg_replace('/\s+/', ' ', pq('#comjshop h1')->text())));
				if(!$product['name']) {
					$this->j('нет названия - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['price'] =  intval(preg_replace('/\D/', '', floatval(pq('#block_price')->text())));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
				
				}
				
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				// $this->j($product);continue;
				
				foreach( pq('.jshop_prod_description a') as $_a ) {
					pq( $_a )->remove();
				}
				
				$description = pq('.jshop_prod_description')->html();
				$product['description'] = $description;
				if( $manuf = trim(pq('[name="product"] .manufacturer_name span')->text()) ) {
					$product['manufacturer'] = $manuf;
				}
				$opt_name = trim(pq('.jshop_prod_attributes .attributes_name')->text());
				$opts = pq('.jshop_prod_attributes [id^=block_attr_sel_] option');
				
				if( $opt_name && $opts->length ) {
					$opt_html = '<div class="form-group">';
					$opt_html .= '<label for="name">'.$opt_name.'</label>';
					$opt_html .= '<select class="form-control">';
					foreach($opts as $opt) {
						$opt_html .= '<option>' . pq($opt)->text() . '</option>';
					}
					$opt_html .= '</select>';
					$opt_html .= '</div>';
					$product['description'] = $opt_html . $product['description'];
				}
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#list_product_image_middle a[id^=main_image_full_]') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					$product['img'][] = pq($img)->attr('href');
					$product['img'] = array_unique($product['img']);
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);continue;
				
				// поиск атрибутов
				$props_aliases = [
					'Вес лодки (шкуры), кг'=>'Вес (кг)',
					'Вес лодки (кг)'=>'Вес (кг)',
					'Вес (комплект), кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Высота транца, мм (+/-)'=>'Высота транца, мм',
					'Высота транца(мм)'=>'Высота транца, мм',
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
					'Максимальная мощность мотора л.с.'=>'Мощность мотора, л.с.',
					'Масса лодки в комплекте, кг'=>'Вес (кг)',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность двигателя, л.с.(max)'=>'Мощность мотора, л.с.',
					'Макс мощность ПЛМ, л.с.'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Пассажировместимость (чел)'=>'Пассажировместимость',
					'Пассажировместимость, чел.'=>'Пассажировместимость',
					'Вместимость, чел.'=>'Пассажировместимость',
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
					'Ширина кокпита (мм)'=>'Ширина кокпита, см',
					'Ширина кокпита, м'=>'Ширина кокпита, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Ширина,м'=>'Ширина, см',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('#product-features tr') as $prop) {
					$prop_name = trim(pq('.name', $prop)->text());
					$prop_val = trim(pq('.value', $prop)->text());
					
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					if( in_array($prop_name, [
					'Размер палубы',
					'Размер кокпита (длина,ширина ,высота),см',
					'Диаметр баллона, см',
					'Плотность ткани палуба и дно гр/м2',
					'Плотность ткани киля г/м2',
					'Тип швов',
					'Осадка, см',
					'Размер свернутой лодки (шкуры), см',
					'Высота банки (см)',
					'Макс. высота волны, м',
					'Длина кокпита макс., см',
					'Длина кокпита, мин., см',
					'Ширина кокпита макс.,см',
					'Ширина кокпита мин.,см',
					'Длина сиденья кормового, см',
					'Ширина сиденья кормового, см',
					'Высота сиденья кормового над палубой, см',
					'Проем носового нижнего рундука, см',
					'Проем носового верхнего рундука, см',
					'Размер носового сиденья, см',
					'Размер сиденья кормового, см',
					'Размер сиденья среднего кормового, см',
					'Размеры носовой горизонтальной площадки в форме трапеции минимальные, см',
					'Размеры носовой горизонтальной площадки в форме трапеции максимальные, см',
					'Килеватость днища на транце, гр',
					'Килеватость днища на миделе, гр',
					'Высота борта в кокпите, см','Наибольшая ширина(корпус), см','Длина (корпус), см','Стрингер, см','Крепление сидений лик-трос','Объем баллона, м3','Макс вес ПЛМ, кг','Наличие кильсона','Мощность ПЛМ л.с.(рекомендуемая)','Длина (корпус), см', 'Длина кокпита (максимально) (мм)', 'Длина кокпита (минимально) (мм)', 'Ширина кокпита (максимально) (мм)', 'Ширина кокпита (минимально) (мм)']) ) {
						continue;
					}
					// if( in_array($prop_name, ['Диаметр борта (см)', 'Длина, см','Ширина, см', 'Длина кокпита, см', 'Ширина кокпита, см']) ) {
						// $prop_val = floatval(str_replace(',','.',$prop_val)) * 100;
					// }
					
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;
			
					if( strpos($product['category'], 'Средства сплава') !== false ) {
						$product['vendor_category'][]  = 'Лодки и катера@@Средства сплава';
					}
					elseif( strpos($product['category'], 'Спасжилеты') !== false ) {
						$product['price']  += 300;
						$product['vendor_category'][]  = 'Жилеты спасательные/страховочные';
					}
					elseif( strpos($product['category'], 'Товары для туризма@@Палатки') !== false && strpos($product['name'], 'Тент') !== false )  {
						$product['vendor_category'][]  = 'Товары для туризма@@Туристические тенты';
					}
					
					elseif( strpos($product['category'], 'Кофры для квадроциклов') !== false ) {
						$product['vendor_category'][]  = 'Мототехника@@Кофры для снегоходов и квадроциклов@@Кофры для квадроциклов';
						$product['vendor_category'][]  = 'Мототехника@@Квадроциклы@@Кофры для квадроциклов';
					}
					
				
					elseif( strpos($product['category'], '@@Кофры для снегоходов@@') !== false ) {
						$product['vendor_category'][]  = 'Мототехника@@Кофры для снегоходов и квадроциклов@@Кофры для снегоходов';
						$product['vendor_category'][]  = 'Мототехника@@Снегоходы@@' . str_replace('Кофры для снегоходов и квадроциклов', 'Аксессуары для снегоходов', $product['category']);
					}
				
					elseif( strpos($product['category'], '@@Чехлы для техники') !== false ) {
						$product['vendor_category'][]  = 'Мототехника@@Чехлы для техники';
					}
					
					elseif( strpos($product['category'], '@@Акссесуары для снегоходов') !== false ) {
						$product['vendor_category'][]  = 'Мототехника@@Снегоходы@@Аксессуары для снегоходов';
					}
					elseif(trim($product['category'])) {
						$product['vendor_category'][] = trim($product['category']);
					}
					
				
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
			
			// $this->j(pq('.pagination ')->html(),0);
			
			$next_page = $doc->find('.pagination a[title="Вперед"]');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content([$href, $base_cat]);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new BasegNskParser('baseg.nsk.ru', 'https://baseg.nsk.ru');
	
	$Parser->exec();
