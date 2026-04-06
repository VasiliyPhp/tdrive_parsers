<?php
	
	require '../Parser.php';
	
	class FlincShopParser extends Parser {
		private $props = [];
		
		public function grab(){
			
			$needle_cats = [
			'/category/naduvnye-lodki/',
			'/category/lodki-rib-fortis/',
			'/category/lodki-rib-fortis/dopolnitelnoe-oborudovanie-dlya-rib/'
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url,0);
			$content = file_get_contents($cat_url);
			$content = preg_replace('/<head.*<\/head>/mis', '', $content);
				
			$doc = phpQuery::newDocumentHtml($content);
			pq('body')->html(html_entity_decode(pq('body')->html()));
			// echo  $doc->find('.pagination a.inline-link'); continue;
			foreach(pq('.product-list .product .product_name a') as $link) {
// continue;
				// sleep(1);
				$product = [];	
				$product['link'] = $this->site . pq($link)->attr('href');
				$this->j($product['link'], 0);
				// $this->j('перед парсингом страницы товара',0);
				$content = file_get_contents($product['link']);
				// $this->j('после парсинга страницы товара',0);
				$content = preg_replace('/<head.*<\/head>/mis', '', $content);
				$good_doc = phpQuery::newDocumentHtml($content );
					// $this->j($product);
			
				pq('body')->html(html_entity_decode(pq('body')->html()));
				$price = pq('.product_page .add2cart [data-price]')->attr('data-price');
				
				$product['price'] = intval(preg_replace('/\D/', '', $price));
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
				}
					// $this->j($product);
				
				$product['name']  = trim(pq('h1.product-name [itemprop="name"]')->text());
				// echo mb_detect_encoding($product['name']); die;
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске';
				
				$product['category'] = $category = pq('#product-categories a')->text();
				if( strpos($category, 'УЦЕНКОЙ') !== false ) {
					j("Пропускаем с уценкой", 0);
					continue;
				}
				if( strpos($category, 'Аксессуары') !== false) {
					j("Пропускаем Аксессуары", 0);
					continue;
				}
				if( pq('.stock-none')->length) {
					j("Пропускаем .stock-none", 0);
					continue;
				}
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				pq('.shop2-product-article span')->remove();
				$sku = pq('.articul .artnumber')->text();
				if( $sku ) {
					$product['sku'] = $product['model'] = $sku;
				}
				foreach( pq('#shop2-tabs-2 a') as $_a ) {
					pq($_a)->replaceWith(pq($_a)->text());
				}
				pq('#product-description figure')->remove();
				pq('#product-description .video-container')->remove();
				pq('#product-description .kmthreesixty')->remove();
				foreach( pq('#product-description a') as $_a ) {
					pq( $_a )->replaceWith( pq($_a)->text() );
				}
				foreach( pq('#product-description p') as $_p) {
					if( !trim(pq($_p)->text()) ) {
						pq($_p)->remove();
					}
				}
				$description = pq('#product-description')->html();
				
				$product['description'] = $description;
				$product['description'] .= pq('#product-features')->html();
				
				$product['short_description'] = pq('.pp_short_description')->text();
				// $this->j($product);
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.more-images a[data-img-id]') as $img)	{
					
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
					'Бренд'=>'Бренд',
					'Высота транца, мм (+/-)'=>'Высота транца, мм',
					'Грузоподъемность, кг'=>'Грузоподъемность, кг',
					'Ширина, см'=>'Ширина, см',
					'Длина, см'=>'Длина, см',
					'Длина изделия, см'=>'Длина, см',
					'Вместимость, чел.'=>'Пассажировместимость',
					'Вес лодки (шкуры), кг'=>'Вес (кг)',
					'Мощность ПЛМ л.с.(рекомендуемая)'=>'Мощность мотора рекомендуемая',
					'Мощность двигателя, л.с.(max)'=>'Мощность мотора, л.с.',
				];
				
				$product['props'] = [];
				
				foreach(pq('#product-features tr') as $prop) {
					$prop_name = trim(pq('.name', $prop)->text());
					$prop_val = trim(pq('.value', $prop)->text());
					
						
					$this->props[] = $prop_name;
					$this->props = array_unique($this->props);
					// continue;
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
				
					if( in_array($prop_name, ['Высота транца, мм', 'Грузоподъемность, кг', 'Длина, см','Ширина, см', 'Вес (кг)', 'Мощность мотора рекомендуемая', 'Мощность мотора, л.с.']) ) {
						$prop_val = floatval($prop_val);
					}
					
					if( $prop_name == 'Бренд' ) {
						$product['manufacturer'] = $prop_val;
						continue;
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;

				// $this->j('после схранения атрибутов',0);
				// continue;
				$col_props = array_column($product['props'], 1, 0);
				if( strpos($product['category'], 'Дополнительное оборудование для РИБ') !== false ) {
					$product['vendor_category'][] = 'Лодки и катера@@Лодки RIB ( РИБ )@@Лодки РИБ FORTIS@@Дополнительное оборудование для лодок РИБ FORTIS';
					$product['name'] = $product['name'] . ' (РИБ FORTIS)';
					$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске';
				}
				elseif( strpos($product['category'], 'РИБ') === false ) {
					$vendor_category = 'Лодки и катера@@Лодки ПВХ';
					if( isset($product['manufacturer']) ) {
						$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'];
					}
					
					if( strpos($product['category'], 'гребные') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Гребные лодки';
					}
					
					if( strpos($product['category'], 'фальшбортом') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@С фальшбортом';
					}
					
					if( strpos($product['category'], 'надувным') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Лодки с надувным дном';
					}
					
					if( strpos($product['category'], 'Килевые') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Килевые';
					}
					
					if( strpos($product['category'], 'жестким дном') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Пайольные';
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
				}
				elseif( strpos($product['category'], 'РИБ') !== false ){
					$product['manufacturer'] = 'FORTIS';
					$product['vendor_category'][] = 'Лодки и катера@@Лодки RIB ( РИБ )@@Лодки РИБ ' . $product['manufacturer'];
				}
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
	
	$Parser = new FlincShopParser('flinc-shop.ru', 'https://flinc-shop.ru');
	
	$Parser->exec();
