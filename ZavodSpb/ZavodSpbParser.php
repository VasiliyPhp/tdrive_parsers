<?php
	
	require '../Parser.php';
	
	class ZavodSpbParser extends Parser {
		private $props = [];
		
		public function grab(){
			
			$needle_cats = [
			'/lodki-pvh',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			foreach(pq('.catal-item>a.catal-img') as $link) {

				// sleep(1);
				
				$product = [];	
				$product['link'] = pq($link)->attr('href');
				$this->j($product['link'], 0);
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.bk_price[data-price]')->attr('data-price');
				// $price->find('.currency')->remove();
				$product['price'] = intval(preg_replace('/\D/', '', $price));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
				
				}
				
				$product['name']  = pq('.breadcrumbs [property="itemListElement"]:last [property="name"]')->text();
				$product['h1'] = $product['name'];

				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				
				$product['category'] = $category = pq('.breadcrumbs [property="itemListElement"] a:last')->text();
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$product['manufacturer'] = 'RiverBoats';
				
				$description = pq('.text-opis[data-content="description"]')->html();
				
				foreach( pq('.text-opis') as $text_opis ) {
					if( in_array( trim(pq('strong', $text_opis)->text()), ['ШТАТНАЯ КОМПЛЕКТАЦИЯ:', 'КОМПЛЕКТАЦИЯ:'] ) ) {
						$description .= pq($text_opis)->html();
					}
					elseif( strpos(pq($text_opis)->text(), 'ТЕХНИЧЕСКИЕ ХАРАКТЕРИСТИКИ') !== false ) {
						$props = pq($text_opis);
						$description .= pq($text_opis)->html();
					}
				}
				
				$product['description'] = $description;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.boats-gal .boats-gal-item-img') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					$product['img'][] = pq($img)->attr('data-bg');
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
					'Длина (мм)'=>'Длина, см',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Вес'=>'Вес (кг)',
					'Вес (кг)'=>'Вес (кг)',
					'Вес (лодка+комплектующие) (кг)'=>'Вес (кг)',
					'Вес (лодка+комплектующие+пайол) (кг)'=>'Вес (кг)',
					'Грузоподъемность (кг)'=>'Грузоподъемность, кг',
					'Рекомендуемая мощность мотора (л.с.)'=>'Мощность мотора рекомендуемая',
					'Пассажировместимость'=>'Пассажировместимость',
					'Пассажировместимость (чел)'=>'Пассажировместимость',
					'Ширина (мм)'=>'Ширина, см',
					
				];
				
				$product['props'] = [];
				if( $props instanceof phpQueryObject ) {
					$props->find('strong, span[style^=font-size: 14]')->remove();
					$props_html = preg_replace('/ТЕХНИЧЕСКИЕ ХАРАКТЕРИСТИКИ:?/', '', $props->html());
					$props_html = preg_replace('/<p>([^<]+)<\/p>/', '<br>$1', $props_html);
					$props_array = explode('<br>', $props_html);
					// if( count($props_array) < 2 ) {
						// $props_array = preg_split('/<p>([^<]+)</', $props_html);
					// }
					foreach($props_array as $prop) {
						$prop = explode(':', strip_tags($prop));
						if( count($prop) < 2 ) {
							continue;
						}
						$prop_name = trim($prop[0]);
						$prop_val = trim($prop[1]);
						
						
					$this->props[] = $prop_name;
					$this->props = array_unique($this->props);
					// continue;
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
				
					if( in_array($prop_name, ['Длина, см', 'Ширина, см', 'Длина кокпита, см', 'Ширина кокпита, см', 'Диаметр баллона, см']) ) {
						$prop_val = intval($prop_val) / 10;
					}
					
					if( in_array($prop_name, ['Мощность мотора, л.с.', 'Вес (кг)', 'Грузоподъемность, кг', 'Мощность мотора рекомендуемая', 'Пассажировместимость']) ) {
						$prop_val = floatval($prop_val);
					}
					
					$product['props'][$prop_name] = [$prop_name, $prop_val];
					}
				}
				// $this->j($product);
				// continue;
				$col_props = array_column($product['props'], 1, 0);
				$vendor_category = 'Лодки и катера@@Лодки ПВХ';
				if( $category == 'Лодки РИБ' ) { 
					$product['vendor_category'][] = 'Лодки и катера@@Лодки RIB ( РИБ )@@Лодки РИБ ' . $product['manufacturer'];
				} elseif ( $category == 'РИБ SKYLARK' ) { 
					$product['vendor_category'][] = 'Лодки и катера@@Лодки RIB ( РИБ )@@Лодки РИБ SKYLARK' ;
				} else {
					
					$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'];
					switch( $category ) {
					
						case ('Лодки ПВХ с надувным дном низкого давления (НДНД)') : 
							$product['vendor_category'][] = $vendor_category . '@@Лодки с надувным дном'; 
							break;
						case ('Лодки ПВХ с жестким дном') :  
							
						case ('Лодки ПВХ с алюминиевым дном') : 
							$product['vendor_category'][] = $vendor_category . '@@Пайольные'; 
							break;
						case ('Лодки ПВХ с фальшбортами') : 
							$product['vendor_category'][] = $vendor_category . '@@С фальшбортом'; 
							break;
					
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
					if(strpos($product['name'], 'Киль') !== false ) {
						 $product['vendor_category'][] = $vendor_category . '@@Килевые';
					}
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
			}
			
			// j('ищем другую страницу',0);
			$next_page = $doc->find('.module-pagination a.flex-next');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new ZavodSpbParser('zavod-spb.ru', 'https://zavod-spb.ru');
	
	$Parser->exec();
