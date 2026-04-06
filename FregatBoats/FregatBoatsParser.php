<?php
	
	require '../vendor/JSON.php';
	require '../Parser.php';
	
	class FregatBoatsParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/catalog/lodki/',
			'/catalog/motory/lodochnye-motor-fregat/',
			// '/catalog/aksessuary/vodometnye-nasadki',
			// '/catalog/sap-doski',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			foreach(pq('.catalog_block.block_list .item-title a') as $link) {

				// sleep(1);
				
				$product = [];	
				$product['link']  = $this->site . pq($link)->attr('href');	
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('[itemprop="lowPrice"], [itemprop="price"]')->attr('content');
				// $price->find('.currency')->remove();
				$product['price'] = intval(preg_replace('/\D/', '', $price));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link']);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name']  = pq('#pagetitle')->text();
				$product['h1'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$product['manufacturer'] = 'ФРЕГАТ';
				
				$description = pq('.detail_text');
				
				$product['description'] = $description->html();
				$product['category'] = $category = pq('.bx-breadcrumb-item>a:last')->text();
				
				$product = array_map('trim', $product);
				
				$offers = [];
				$json = new Services_JSON();
				foreach(pq('script') as $script) {
					$matches = [];
					// if ( preg_match('/JCCatalogElement\((.*)\);/', pq($script)->text(), $matches) ) {
					if ( preg_match_all("/'OFFERS':(\[.*\]),'OFFER_SELECTED/s", pq($script)->text(), $matches) ) {
						// $this->j(($matches[1][0]));
						$offers = $json->decode($matches[1][0]);
						break;
					}
				}
				if(count($offers)) {
					$product['modifications'] = [];
					foreach($offers as $offer) {
						$_images = [];
						foreach($offer->SLIDER as $slide) {
							$_images[] = $this->site . $slide->SRC;
						}
						$product['modifications'][] = [
							'name' => $offer->NAME,
							'img' => $_images,
						];
					}
				}
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.item_slider li[id^="photo"]') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = $this->site . pq('a', $img)->attr('href');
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
					'Тип дна'=>'Тип днища',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Вес, кг'=>'Вес (кг)',
					'Вес лодки (кг)'=>'Вес (кг)',
					'Длина лодки (см)'=>'Длина, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Объем (куб. см)'=>'Рабочий объём двигателя, см3',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('#props [itemprop="additionalProperty"]') as $prop) {
					$prop_name = trim(pq('[itemprop="name"]', $prop)->text());
					$prop_val = trim(pq('[itemprop="value"]', $prop)->text());
					
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				// $this->j($product);continue;
				$col_props = array_column($product['props'], 1, 0);
				
				// лодки
				if(strpos($cat_url, '/catalog/lodki') !== false){ 
					$vendor_category = 'Лодки и катера@@Лодки ПВХ';
					$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'];
					if(isset($product['category']) ) {
						$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'] . '@@' . $product['category'];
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
					if(strpos($category, 'Гребные') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Гребные лодки';
					}
					if(strpos($category, 'НДНД') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Лодки с надувным дном';
					}
					if(strpos($category, 'с пайолом') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Пайольные';
					}
					if(strpos($category, 'под водомет') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@Под водомет';
					}
					if(strpos($category, 'с фальшбортом') !== false ){
						$product['vendor_category'][] = $vendor_category . '@@С фальшбортом';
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
				} //лодочные моторы
				elseif(strpos($cat_url, '/catalog/motory') !== false){
					
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					
					if(isset($col_props['Тип']) && $col_props['Тип'] == '2-тактный'){
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
					}
					if(isset($col_props['Тип']) && $col_props['Тип'] == '4-тактный'){
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
					}
					
					if(strpos($category, 'Водометы') !== false ){
						$product['vendor_category'][] = 'Лодочные моторы@@Водометные моторы';
					}
					if(strpos($category, 'Лодочные моторы EFI') !== false ){
						$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
					}
				}
								
				// $this->j($product);
				$products = [];
				if(isset($product['modifications']) && count($product['modifications'])) {
					foreach($product['modifications'] as $key=>$mod) {
						$products[$key] = array_merge($product, $mod);
						$products[$key]['h1'] = $products[$key]['name'];
					}
					// $this->j($products);
				} 
				else {
					$products[] = $product;
				}
				foreach($products as $_product) {
					$good_doc->unloadDocument();
					$goods = [];
					if(file_exists(static::CACHE_FILE)){
						$goods = unserialize(file_get_contents(static::CACHE_FILE));
					}
					
					$goods[] = $_product;
					file_put_contents(static::CACHE_FILE, serialize($goods));
					// return;
				}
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
	
	$Parser = new FregatBoatsParser('fregat-boats.ru', 'https://www.fregat-boats.ru');
	
	$Parser->exec();
