<?php
	
	require '../Parser.php';
	
	class SibriverParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/magazin/folder/lodki-motornye',
			'/magazin/folder/lodki-motornye'
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			foreach(pq('main.site-main .shop-product-item .product-name a') as $link) {

				// sleep(1);
				
				$product = [];	
				$product['link'] = $this->site . pq($link)->attr('href');
				$this->j($product['link'], 0);
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.product-price #shop2-set-total')->text();
				// $price->find('.currency')->remove();
				// $this->j(pq('.product-price #shop2-set-total')->length);
				$product['price'] = intval(preg_replace('/\D/', '', $price));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name']  = htmlspecialchars(trim(pq('h1')->text()));
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				
				if( strpos($product['name'], 'ЛОДКА ПВХ' ) === false ) {
					$this->j('Не лодка ' . $product['name'] . ' - пропускаем', 0);
					continue;
				}
				$product['category'] = $category = pq('.folders-shared li.opened.active a')->text();
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$product['manufacturer'] = 'SibRiver';
				pq('.shop2-product-article span')->remove();
				$sku = pq('.shop2-product-article span')->text();
				if( $sku != 'Нет') {
					$product['sku'] = $product['model'] = $sku;
				}
				foreach( pq('#shop2-tabs-2 a') as $_a ) {
					pq($_a)->replaceWith(pq($_a)->text());
				}
				$description = pq('#shop2-tabs-2')->html();
				
				$product['description'] = $description;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.product-image .thumb-item a') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					$product['img'][] = $this->site . pq($img)->attr('href');
					$product['img'] = array_unique($product['img']);
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);continue;
				
				// поиск атрибутов
				$props_aliases = [
					'Вес лодки (кг)'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Высота транца(мм)'=>'Высота транца, мм',
					'Грузоподъемность (кг)'=>'Грузоподъемность, кг',
					'Диаметр баллона (мм)'=>'Диаметр баллона, см',
					'Диаметр борта, м'=>'Диаметр борта (см)',
					'Длина (мм)'=>'Длина, см',
					'Длина кокпита (мм)'=>'Длина кокпита, см',
					'Длина кокпита, м'=>'Длина кокпита, см',
					'Длина лодки (см)'=>'Длина, см',
					'Длина, м'=>'Длина, см',
					'Максимальная мощность мотора л.с.'=>'Мощность мотора, л.с.',
					'Масса лодки в комплекте, кг'=>'Вес (кг)',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Пассажировместимость (чел)'=>'Пассажировместимость',
					'Пассажировместимость, чел.'=>'Пассажировместимость',
					'Плотность ткани, г./м.кв.'=>'Плотность ткани (гр/м2)',
					'Плотность ткани'=>'Плотность ткани (гр/м2)',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Рекомендуемая мощность мотора (л.с.)'=>'Мощность мотора рекомендуемая',
					'Тип дна'=>'Тип днища',
					'Толщина транца (мм)'=>'Толщина транца, мм',
					'Ширина (мм)'=>'Ширина, см',
					'Ширина кокпита (мм)'=>'Ширина кокпита, см',
					'Ширина кокпита, м'=>'Ширина кокпита, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Ширина,м'=>'Ширина, см',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('.shop-product-params>div') as $prop) {
					$prop_name = trim(pq('.param-title', $prop)->text());
					$prop_val = trim(pq('.param-body', $prop)->text());
					
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					if( in_array($prop_name, ['Длина кокпита (максимально) (мм)', 'Длина кокпита (минимально) (мм)', 'Ширина кокпита (максимально) (мм)', 'Ширина кокпита (минимально) (мм)']) ) {
						continue;
					}
					if( in_array($prop_name, ['Диаметр борта (см)', 'Длина, см','Ширина, см', 'Длина кокпита, см', 'Ширина кокпита, см']) ) {
						$prop_val = floatval(str_replace(',','.',$prop_val)) * 100;
					}
					
					if( $prop_name == 'Упаковка' ) {
						continue;
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				$product['is_greb'] = strpos( pq('.site-path-wrap')->text(), 'гребн' ) === true;

				// $this->j($product);continue;
				$col_props = array_column($product['props'], 1, 0);
				$vendor_category = 'Лодки и катера@@Лодки ПВХ';
				$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'];
				
				if(isset($product['category']) ) {
					$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'] . '@@' . $product['category'];
				}
				if( $product['is_greb'] ){
					$product['vendor_category'][] = $vendor_category . '@@Гребные лодки';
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
					
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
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
			$next_page = $doc->find('.shop2-pagelist .page-next a');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new SibriverParser('sibriver.ru', 'https://sibriver.ru');
	
	$Parser->exec();
