<?php
	
	require '../Parser.php';
	
	class ForzamarineParser extends Parser {
		private $props = [];

		public function grab(){
			
			$needle_cats = [
			// '/product-category/lodki-povyshennoj-morehodnosti/',
			'/katalog/lodki-pvx/lodki-povyishennoj-morehodnosti/',
			
			// '/product-category/lodki-s-kilem/',
			
			'/katalog/lodki-pvx/lodki-pvx-s-zhestkim-dnom/',
			
			// '/product-category/lodki-s-naduvnym-dnom/',
			'/katalog/lodki-pvx/lodki-s-naduvnyim-dnom/',
			
			// '/product-category/aksessuary-dlya-lodok-rib/',
			'/katalog/aksessuaryi-dlya-lodok-rib/',
			
			'/katalog/lodki-rib/',
			
			'/katalog/stekloplastikovye-katera/', 
			// '/rib/',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			// $this->j($this->props);

		}
		
		private function get_content ($cat_url) {
			// $this->j('категория ' . $cat_url, 0);
			$content = file_get_contents($cat_url);
			
			$doc = phpQuery::newDocumentHtml($content);
			
			foreach(pq('#mse2_results .ms2_product a.product__pagetitle') as $link) {
				// continue;
				// sleep(1);
				
				$product = [];	
				
				$product['link'] = $this->site  . '/' . pq($link)->attr('href');
				$this->j($product['link'], 0);
				
				$content = file_get_contents($product['link']);
				$good_doc = phpQuery::newDocumentHtml($content );
				
				// $this->j($good_doc->__toString());
				$name = pq('.breadcrumb-item:last')->remove()->text();
				$product['name'] = $product['model'] = $product['sku'] = $name;
				
				$product['category'] =  $category = trim(pq('.breadcrumb-item:last')->text());
				
				switch($category) {
					case ('Лодки повышенной мореходности') : ;
					case ('Лодки ПВХ с надувным дном') : ;
					case ('Лодки ПВХ с жестким дном') : if( mb_stripos($name, 'лодка') === false ) {
							$product['name'] = 'Лодка ПВХ ' . $name;
						}
						break;
					case ('Стеклопластиковые катера Рокот') : $product['name'] = 'Стеклопластиковый катер ' . $name; break;
					case ('Лодки РИБ Навигатор') : $product['name'] = 'Лодка РИБ ' . $name; break;
				}
				
				// Parser::j($product['category']);
				
				$product['h1'] = $product['name'];
				
				$product['title'] = 'Купить ' . $product['name']  . ' | цена, характеристики, описание, отзывы';
				
				$product['price'] =  intval(preg_replace('/\D/', '', pq('#msProduct .product-box .price')->text()));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
					
				}
					
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				// $this->j($product); continue;
				
				$description = pq('#tab2');
				pq('a, h3', $description)->remove();
				foreach(pq('div, h4', $description) as $div) {
					if( in_array(trim(pq($div)->text()), ['Акция!', 'В подарок', 'При покупке этого товара - дополнительное оборудование и тюнинг в подарок:', 'При покупке этого товара - дополнительное оборудование и тюнинг.', 'Данный товар можно приобрести всего за 28 800,00 рублей!']) ) {
						pq($div)->remove();
					}
				}
				
				$product['description'] = '<h3>Описание товара ' . $product['name'] . '</h3>' . $description->html();
				pq('#tab1 h3')->remove();
				if( trim(pq('#tab1')->text()) ) {
					$tmp_desc = pq('#tab1')->html();
					$product['description'] .=  '<h3>Все характеристики ' . $product['name'] . '</h3>' . pq('#tab1')->html();
					
				}
				pq('#tab3 h3')->remove();
				if( trim(pq('#tab3')->text()) ) {
					$tmp_desc = pq('#tab3')->html();
					$product['description'] .=  '<h3>Комплектация ' . $product['name'] . '</h3>' . pq('#tab3')->html();
					
				}
				$product['short_description'] = '* О наличии дополнительного оборудования и аксессуаров уточняйте у менеджера';
				$product['manufacturer'] = 'Навигатор';
				
				// $this->j($product);continue;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#msProduct .product-main-img a') as $img)	{
					
					$product['img'][] = $this->site . pq($img)->attr('href');
					$product['img'] = array_unique($product['img']);
					if( ++$count_imgs > 10 ){
						break;
					}
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				
				// поиск атрибутов
				$props_aliases = [
				'Длина мах, см'=>'Длина, см',
				'Длина мах, см.'=>'Длина, см',
				'Длина, см'=>'Длина, см',
				'Длина, см.'=>'Длина, см',
				'Грузоподъемность, кг'=>'Грузоподъемность, кг',
				'Грузоподъемность, кг.'=>'Грузоподъемность, кг',
				'Макс. грузоподъемность, кг'=>'Грузоподъемность, кг',
				'Макс. грузоподъемность, кг'=>'Грузоподъемность, кг',
				'Макс. мощность мотора, л.с.'=>'Мощность мотора, л.с.',
				'Макс. пассажировместимость, чел.'=>'Пассажировместимость',
				'Максимальная грузоподъемность'=>'Грузоподъемность, кг',
				'Максимальная мощность мотора л.с.'=>'Мощность мотора, л.с.',
				'Максимальная мощность мотора'=>'Мощность мотора, л.с.',
				'Максимальная мощность мотора, л.с.'=>'Мощность мотора, л.с.',
				'Пассажировместимость, чел.'=>'Пассажировместимость',
				'Рекомендуема мощность мотора, л.с.'=>'Мощность мотора рекомендуемая',
				'Рекомендуемая мощность мотора, л.с.'=>'Мощность мотора рекомендуемая',
				'Ширина мах, см'=>'Ширина, см',
				'Ширина мах, см.'=>'Ширина, см',
				'Ширина, см'=>'Ширина, см',
				'Ширина, см.'=>'Ширина, см',
				'Масса лодки в комплекте, кг'=>'Вес (кг)',
				'Масса лодки в комплекте, кг.'=>'Вес (кг)',
				
				];
				
				$product['props'] = [];
				
				foreach(pq('#tab1 .product-table-row') as $key=>$prop) {
					
					$prop_name = trim(pq($prop)->find('div:eq(0)')->text());
					$prop_val = trim(pq($prop)->find('div:eq(1)')->text());
					
					
					$this->props[] = $prop_name;
					$this->props = array_unique($this->props);
					// continue;
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if( !in_array($prop_name, array_values($props_aliases)) ) {
						continue;
					}
					if( in_array($prop_name, ['Толщина транца, мм','Высота транца, мм']) ) {
						$prop_val = floatval(str_replace(',','.',$prop_val)) * 10;
					}
					// if( in_array($prop_name, ['Мощность мотора рекомендуемая','Мощность мотора, л.с.', 'Грузоподъемность, кг', 'Пассажировместимость', 'Длина, см', 'Ширина, см', 'Вес (кг)']) ) {
						
						$prop_val = floatval($prop_val);
						
					// }
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);
				// continue;
				
				
				$col_props = array_column($product['props'], 1, 0);
				
				$vendor_category = 'Лодки и катера';
				
				if( $product['category'] == 'Аксессуары для лодок РИБ' ) {
					$product['vendor_category'][] = $vendor_category . '@@Лодки RIB ( РИБ )@@Лодки РИБ ' . $product['manufacturer'] . '@@Аксессуары для РИБ ' . $product['manufacturer'];
				}
				elseif( $product['category'] == 'Лодки РИБ Навигатор' )  {
					$product['vendor_category'][] = $vendor_category . '@@Лодки RIB ( РИБ )@@Лодки РИБ ' . $product['manufacturer'];
				}
				elseif( $product['category'] == 'Стеклопластиковые катера Рокот' ) {
					$product['manufacturer'] = 'РОКОТ';
					$product['vendor_category'][] = $vendor_category . '@@Катера и алюминиевые лодки@@Стеклопластиковые катера';
					$product['vendor_category'][] = $vendor_category . '@@Катера и алюминиевые лодки@@Стеклопластиковые катера ' . $product['manufacturer'];
				}
				else {
					$product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@Лодки ПВХ ' . $product['manufacturer'];
					if( $product['category'] == 'Лодки ПВХ с надувным дном' ) {
						$product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@Лодки с надувным дном';
						$product['tag'][] = 'Надувное дно';
					}
					if( $product['category'] == 'Лодки повышенной мореходности' ) {
						$product['tag'][] = 'Повышенная мореходность';
					}
					if( $product['category'] == 'Лодки ПВХ с жестким дном' ) {
						$product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@Пайольные';
						$product['tag'][] = 'Жесткое дно';
					}
					// раскидываем по категориям тегов по длине лодки
					if(isset($col_props['Длина, см'])){
						$length = (int)$col_props['Длина, см'];
						if( $length >= 300 && $length <= 350) {
							$product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@от 3 до 3,5 м';
						}
						if( $length > 350 && $length < 400) {
							$product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@от 3.6 до 3.9 м';
						}
						if( $length >= 400 && $length <= 500) {
							$product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@от 4 до 5 м';
						}
						$product['tag'][] = $col_props['Длина, см'] . ' см';
					}
						
					if( isset($col_props['Мощность мотора, л.с.']) ) {
						switch($col_props['Мощность мотора, л.с.']) {
							case '15' : $product['vendor_category'][]  = $vendor_category . '@@Лодки ПВХ@@Под мотор 15 л/с';
								break;
								
							case '9,8' : $product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@Под мотор 9,9 л/с';
								break;
								
							case '9.8' : $product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@Под мотор 9,9 л/с';
								break;
								
							case '9,9' : $product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@Под мотор 9,9 л/с';
								break;
								
							case '9.9' : $product['vendor_category'][] = $vendor_category . '@@Лодки ПВХ@@Под мотор 9,9 л/с';
								break;
								
							case '5' : $product['vendor_category'][]   = $vendor_category . '@@Лодки ПВХ@@Под мотор 5 л/с';
								break;
								
						}
						$product['tag'][] = $col_props['Мощность мотора, л.с.'] . ' лс';
					}
				}
				
				$product['tag'][] = $product['manufacturer'];
				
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
			
			// $this->j(pq('.pagination ')->html(),0);
			// echo $doc->find('ul.page-numbers [aria-current="page"]')->parent()->next()->find('a'); die;
			$next_page = $doc->find('ul.page-numbers [aria-current="page"]')->parent()->next()->find('a');
			if( $next_page->length && $next_page->text() != '»' ) {
				$href = $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new ForzamarineParser('forzamarine.ru', 'https://forzamarine.ru');
	
	$Parser->exec();
