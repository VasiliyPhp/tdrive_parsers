<?php
	
	require '../Parser.php';

	class SnegirfishingParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/catalog/motornye_lodki_pvkh/lodki_serii_pvkh_ndnd_merlin_krechet_340_385_sm/',
			'/catalog/motornye_lodki_pvkh/lodki_serii_pvkh_merlin_krechet_320_385_sm_payol/',
			'/catalog/motornye_lodki_pvkh/lodki_serii_pvkh_eagle_orlan_380_450_sm_payol/',
			'/catalog/motornye_lodki_pvkh/lodki_serii_pvkh_seagull_chayka_300_340_sm_payol/',
			'/catalog/palatki_zimnie_uteplennye/palatki_polar_bird/',
			'/catalog/palatki_zimnie_uteplennye/palatki_snegir/',
			'/catalog/palatki_i_shatry_letnie/letnie_palatki_polar_bird/',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url, 0);
			$content = file_get_contents($cat_url);
				
			$doc = phpQuery::newDocumentHtml($content);
			
			foreach(pq('.catalog_block .item_block .item-title a') as $link) {
// continue;
				// sleep(1);
				$_name = mb_strtolower(pq($link)->text());
				$_cat_name = mb_strtolower(trim(pq('#pagetitle', $doc)->text()));
				if( strpos($_cat_name, 'лодки') !== false ) {
					$this->j('Категория лодок ' . $cat_url, 0);
					if( strpos($_name, 'лодка') === false && strpos($_name, 'плот') === false ) {
						$this->j('не лодка ' . $_name, 0);
						continue;
					}
				}
				// else {
					// $this->j('Категория палаток ' . $cat_url, 0);
					// if( strpos($_name, 'палатка') === false && strpos($_name, 'шатер') === false ) {
						// $this->j('не палатка ' . $_name, 0);
						// continue;
					// }
				// }
				// continue;
				$product = [];	
				
				$product['link'] = $this->site . pq($link)->attr('href');
				$this->j($product['link'], 0);
			// continue;
			// echo file_get_contents($product['link']); die;
				$content = file_get_contents($product['link']);
				$good_doc = phpQuery::newDocumentHtml($content );

				// $this->j($good_doc->__toString());
				$product['name'] = trim(preg_replace('/\s+/', ' ', pq('.breadcrumbs [itemprop="itemListElement"]:last ')->remove()->text()));
				if(!$product['name']) {
					$this->j('нет названия - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['price'] =  intval(preg_replace('/\D/', '', pq('[itemprop="price"]')->attr('content')));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					$good_доc->unloadDocument();
					continue;
				
				}
				
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' | цена, характеристики, описание, отзывы';
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$product['category'] = $category = trim(preg_replace('/\s+/', ' ', pq('.breadcrumbs [itemprop="itemListElement"]:last > a [itemprop="name"]')->remove()->text()));
				// $this->j($product);continue;
				
				// if( strpos(mb_strtolower($category), 'палатки') !== false ) {
					// j( 'палатки',0);
					// continue;
				// }
				if( strpos(($product['name']), 'Пол') !== false ) {
					j( 'Пол',0);
					continue;
				}
				// if( strpos(mb_strtolower($product['name']), 'плот') !== false ) {
					// continue;
				// }
				
				foreach( pq('.detail_text a') as $_a ) {
					pq( $_a )->replaceWith(pq( $_a )->text());
				}
				foreach( pq('.detail_text p') as $_p ) {
					if( !trim(pq( $_p )->text()) ) {
						pq( $_p )->remove();
					}
				}
				foreach( pq('.detail_text h3') as $_h3 ) {
					$_text = trim(pq( $_h3 )->text());
					if( !$_text || $_text == '&nbsp;' ) {
						pq( $_h3 )->remove();
					}
				}
				pq('.detail_text .d1t_ws')->remove();
				if( !is_dir(realpath(dirname(__FILE__)) . '/cache') ) {
					mkdir(realpath(dirname(__FILE__)) . '/cache', 0777, true);
				}
				foreach( pq('.detail_text img') as $_img ) {
					$type = pathinfo(pq( $_img)->attr('data-src'), PATHINFO_EXTENSION);
					$img_path = pq( $_img)->attr('data-src');
					$cache_img = realpath(dirname(__FILE__)) . '/cache/' . base64_encode($img_path) . ".$type";
					if( file_exists($cache_img) ) {
						$img_content = file_get_contents($cache_img);
					}
					else {
						// $this->j('Качаю');
						$img_content =  file_get_contents($this->site . $img_path);
						file_put_contents($cache_img, $img_content);
					}
					
					$base64 = 'data:image/' . $type . ';base64,' . base64_encode($img_content);

					pq( $_img )->attr('src', $base64)->removeAttr('data-lazyload')->removeAttr('data-src')->removeAttr('class')->attr('title', $product['name'])->attr('alt', $product['name']);
				}
				
				$description = pq('.detail_text')->html();
				
				$extra_desc = pq('#postavka');
				if( $extra_desc->length ) {
					$description .= $extra_desc->html();
				}
				
				$extra_desc = pq('#props_list table');
				if( $extra_desc->length ) {
					$description .= $extra_desc->html();
				}
				$product['description'] = str_replace('АКЦИЯ! Бесплатная доставка по всей России!*', '', $description);
				$product['description'] = str_replace('*Акция, бесплатная доставка по всей России!', '', $product['description']);
				$product['description'] = str_replace('*Подробные условия акции здесь:', '', $product['description']);
				$product['description'] = str_replace('https://snegirfishing.ru/sale/', '', $product['description']);
				$product['description'] = str_replace('https://snegirfishing.ru/discounts', '', $product['description']);
				$product['description'] = str_replace('https://snegirfishing.ru/skidki-v-2022-godu', '', $product['description']);
				$product['description'] = str_replace('Скачать инструкцию по установке палатки (PDF)', '', $product['description']);
				$product['manufacturer'] = 'POLAR BIRD';
				if( $model = pq('[itemprop="model"]')->text() ) {
					$product['model'] = $product['sku'] = $model;
				}
				// $this->j($product);continue;
				if($short_desc = pq('#srok_izgotovlenia')->text() ) {
					$product['short_description'] = $short_desc;
				}
				$product = array_map('trim', $product);
				// $this->j($product);continue;
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.slides [id^=photo-] a,.slides link[itemprop="image"]') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					$product['img'][] = $this->site . pq($img)->attr('href');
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
					'Высота транца'=>'Высота транца, мм',
					'Максимальная грузоподъемность'=>'Грузоподъемность, кг',
					'Максимальная грузоподъемность, кг.'=>'Грузоподъемность, кг',
					'Грузо-подъемность, кг'=>'Грузоподъемность, кг',
					'Диаметр баллона'=>'Диаметр баллона, см',
					'Диаметр борта, м'=>'Диаметр борта (см)',
					'Длина наибольшая'=>'Длина, см',
					'Длина кокпита (мм)'=>'Длина кокпита, см',
					'Длина кокпита'=>'Длина кокпита, см',
					'Длина кокпита, м'=>'Длина кокпита, см',
					'Длина лодки (см)'=>'Длина, см',
					'Длина, м'=>'Длина, см',
					'Кол-во гермоотсеков'=>'Kоличество гермоотсеков',
					'Максимальная мощность мотора л.с.'=>'Мощность мотора, л.с.',
					'Масса лодки в комплекте, кг'=>'Вес (кг)',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность двигателя, л.с.(max)'=>'Мощность мотора, л.с.',
					'Макс мощность ПЛМ, л.с.'=>'Мощность мотора, л.с.',
					'Максимально допустимая мощность мотора, л.с.'=>'Мощность мотора, л.с.',
					'Максимальная мощность мотора'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Максимальное кол-во людей на борту'=>'Пассажировместимость',
					'Максимальное кол-во пассажиров'=>'Пассажировместимость',
					'Пассажировместимость, чел.'=>'Пассажировместимость',
					'Вместимость, чел.'=>'Пассажировместимость',
					'Плотность ткани, г./м.кв.'=>'Плотность ткани (гр/м2)',
					'Плотность ПВХ'=>'Плотность ткани (гр/м2)',
					'Плотность ткани, г/м2'=>'Плотность ткани (гр/м2)',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Рекомендуемая мощность мотора (л.с.)'=>'Мощность мотора рекомендуемая',
					'Тип дна'=>'Тип днища',
					'Тип пола'=>'Тип днища',
					'Толщина транца (мм)'=>'Толщина транца, мм',
					'Толщина транца мм'=>'Толщина транца, мм',
					'Ширина наибольшая'=>'Ширина, см',
					'Ширина (мм)'=>'Ширина, см',
					'Ширина кокпита (мм)'=>'Ширина кокпита, см',
					'Ширина кокпита'=>'Ширина кокпита, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Ширина,м'=>'Ширина, см',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('#props_list table tr') as $key=>$prop) {
					if(!$key) {
						continue;
					}
					$prop_name = trim(pq('td:eq(0)', $prop)->text());
					$prop_val = trim(pq('td:eq(1)', $prop)->text());
					
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					if( in_array($prop_name, [
					'* геометрические размеры могут колебаться в пределах',
					'* весовые характеристики могут колебаться в пределах',
					'Слань размер',
					'Масса лодки без ПЛМ, пола и навесного оборудования',
					'Слань, масса',
					'Слань, транспортировочный размер',
					'Транспортировочный размер (лодка)',
					'Размер свернутой лодки (шкуры), см',
					'Высота банки (см)',
					'Макс. высота волны, м',
					'Длина кокпита макс., см',
					'Длина кокпита, мин., см',
					'Ширина кокпита макс.,см',
					'Ширина кокпита мин.,см',
					'Материал палатки',
					'Допуск по массе 10%, допуск по размеру, 2 см.',
					'Длина сиденья кормового, см',
					'Ширина сиденья кормового, см',
					'Высота сиденья кормового над палубой, см',
					'Проем носового нижнего рундука, см',
					'Проем носового верхнего рундука, см',
					'Размер носового сиденья, см',
					'Масса плота в сборе, кг.',
					'Размер сиденья среднего кормового, см',]) ) {
						continue;
					}
					if( in_array($prop_name, ['Длина, см','Ширина, см', 'Длина кокпита, см', 'Ширина кокпита, см']) ) {
						$prop_val = floatval(str_replace(',','.',$prop_val)) / 10;
					}
					else {
						$prop_val = floatval(str_replace(',','.',$prop_val));
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;
		
				if( strpos($product['category'], 'Палатки Polar Bird') !== false ) {
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки';
				}
				if( strpos($product['category'], 'Палатки «Снегирь»') !== false ) {
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Зимние';
				}
				if( strpos($product['category'], 'Палатки зимние утепленные') !== false ) {
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Зимние';
				}
				elseif( strpos($product['category'], 'Палатки и шатры летние') !== false ) {
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Летние';
				}
				elseif( strpos($product['category'], 'Летние палатки Polar Bird') !== false ) {
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Летние';
				}
				elseif( strpos(mb_strtolower($product['category']), 'гребные') !== false ) {
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Гребные лодки';
				}
				elseif( strpos(mb_strtolower($product['category']), 'пайол') !== false ) {
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Пайольные';
				}
				elseif( strpos(mb_strtolower($product['category']), 'нднд') !== false ) {
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки с надувным дном';
				}
				elseif( $product['category'] === 'Моторные лодки ПВХ' ) {
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
				}
				elseif( strpos(($product['category']), 'Аксессуары к гребным лодкам') !== false ) {
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Аксессуары для лодок ПВХ';
				}
				elseif( strpos(($product['category']), 'Доп. оборудование для лодок') !== false ) {
					$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Аксессуары для лодок ПВХ';
				}
				
				elseif( strpos(mb_strtolower($product['name']), 'тент') !== false ) {
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки';
				}
				
				elseif( strpos(mb_strtolower($product['category']), 'полы для палаток') !== false ) {
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки';
				}
				
				elseif( strpos(($product['category']), 'Аксессуары к зимним палаткам') !== false ) {
					$good_doc->unloadDocument();
					continue;
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки';
				}
				elseif( strpos(($product['category']), 'Коврики и банки') !== false ) {
					$good_doc->unloadDocument();
					continue;
					$product['vendor_category'][]  = 'Товары для туризма@@Палатки';
				}
				
				$product['tag'] = [];
				
				$product['tag'][] = isset( $product['props']['Тип двигателя'] ) ? $product['props']['Тип двигателя'][1] : null;
				$product['tag'][] = isset( $product['props']['Длина, см'] ) ? $product['props']['Длина, см'][1] . ' см' : null;
				$product['tag'][] = isset( $product['props']['Мощность мотора, л.с.'] )? $product['props']['Мощность мотора, л.с.'][1] . ' л.с.' : null;
				$product['tag'] = array_filter($product['tag']);
				
				
				// раскидываем по категориям тегов по длине лодки
				$col_props = array_column($product['props'], 1, 0);
				$vendor_category = 'Лодки и катера@@Лодки ПВХ';
				if(isset($col_props['Длина, см']) && strpos(mb_strtolower($product['name']), 'лодка') !== false ){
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
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
				}
			
				
				// $this->j($product,0);
				$good_doc->unloadDocument();
				// die;
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
			}
			
			// $this->j(pq('.pagination ')->html(),0);
			
			$next_page = $doc->find('.module-pagination a.flex-next');
			if($next_page->length){
				$href = $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new SnegirfishingParser('snegirfishing.ru', 'https://snegirfishing.ru');
	
	$Parser->exec();
