<?php
	
	require '../Parser.php';
	// header('Content-type: text/html; charset=windows-1251');
	class UrexParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/katamarany/snaryaga/',
			'/katamarany/vesla/',
			'/katamarany/gruz/',
			'/katamarany/paluby/',
			'/katamarany/2-mesta/',
			'/katamarany/4-mesta/',
			'/rafty/',
			'/lodki/tent/',
			'/lodki/greb/',
			'/lodki/motor/',
			'/lodki/splav/',
			'/palatki/p-5-mest/',
			'/palatki/p-4-mesta/',
			'/palatki/p-3-mesta/',
			'/palatki/p-2-mesta/',
			'/palatki/tenty/',
			'/palatki/banja/',
			'/palatki/palatkadlyaribalki/',
			'/spalnie-meshki/press-m/',
			'/spalnie-meshki/econom/',
			'/spalnie-meshki/lubitelskie/',
			'/spalnie-meshki/prof/',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			
		}
		
		private function get_content ($cat_url) {
			// $this->j('категория ' . $cat_url,0);
			$content = file_get_contents($cat_url);
			// $content = preg_replace('/<head.*<\/head>/mis', '', $content);
				
			$doc = phpQuery::newDocumentHtml($content, 'windows-1251');
			
			foreach(pq('.shop_item ') as $link) {
// continue;
				// sleep(1);
				$product = [];	
				// echo mb_convert_encoding(pq($link)->html(), 'utf-8', 'windows-1251');die;
				// pq($link)->html(mb_convert_encoding( pq($link)->html(), 'utf-8', 'windows-1251') ); 
				if( strpos(pq('.shop_item_price', $link)->text(), '/') !== false ) {
					$product['price'] =  intval(preg_replace('/\D/', '', explode('/',pq('.shop_item_price', $link)->text())[0]));
					$product['short_description'] = 'Цена указана без учета стоимости каркаса';
					// $this->j(pq('.shop_item_title', $link)->text(), 0);
				}
				// if( !pq('.shop_item_price', $link)->length/*  && strpos(pq($link)->html(), 'Внимание! Цена по запросу.') === false   */) {
					// continue;
				// }
				$product['category'] = $cat_url;
				$product['link'] = $this->site . pq('a.shop_item_title', $link)->attr('href');
				$product['name'] = htmlspecialchars(trim(preg_replace('/\s+/', ' ', pq('.shop_item_title', $link)->text())));
				$this->j($product['link'], 0);
			// continue;
			// echo file_get_contents($product['link']); die;
				$content = file_get_contents($product['link']);
				$good_doc = phpQuery::newDocumentHtml($content, 'windows-1251' );
				// pq('body')->html(mb_convert_encoding(pq('body')->html(),  'utf-8'));

				// $this->j($good_doc->__toString());
				// echo pq('.shop_item_table:eq(0) .shop_item_price'); die;
				$price = pq('.shop_item_table:eq(0) .shop_item_price')->text();
				// $price->find('.currency')->remove();
				// $this->j(pq('.product-price #shop2-set-total')->length);
				if( !isset($product['price']) ) {
					$product['price'] = intval(preg_replace('/\D/', '', $price));
				}
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				foreach( pq('.full_text a') as $_a ) {
					pq( $_a )->remove();
				}
				foreach( pq('.full_text img') as $_img) {
					pq($_img)->remove();
				}
				foreach( pq('.full_text iframe') as $_iframe) {
					pq($_iframe)->remove();
				}
				$description = mb_convert_encoding(pq('.full_text')->html(), 'utf-8', 'windows-1251');
				
				$product['description'] = $description;
				$product['manufacturer'] = 'UREX';
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#img_list_table img') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					$product['img'][] = $this->site . pq($img)->attr('src');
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
				switch($product['category']) {
					case ($this->site . '/katamarany/4-mesta/' ) : 
						
					case ($this->site . '/katamarany/2-mesta/' ) : 
						
					case ($this->site . '/katamarany/gruz/' ) : 
						$product['vendor_category'][]  = 'Лодки и катера@@Катамараны';
						break;
						
					case ($this->site . '/katamarany/paluby/' ) : 
						$product['vendor_category'][]  = 'Лодки и катера@@Катамараны@@Палубы для катамаранов ' . $product['manufacturer'];
						break;
						
					case ($this->site . '/katamarany/snaryaga/' ) : 
						
						$product['vendor_category'][]  = 'Лодки и катера@@Катамараны@@Комплектующие и аксессуары для катамаранов';
						break;
				
					case ($this->site . '/katamarany/vesla/' ) : 
						
						$product['vendor_category'][]  = 'Лодки и катера@@Катамараны@@Весла для катамаранов, рафтов, плотов';
						break;
				
				
					case ($this->site . '/rafty/' ) : 
						$product['vendor_category'][]  = 'Лодки и катера@@Рафты (плоты турестические)';
						break;
						
					case ($this->site . '/lodki/motor/' ) : 
						$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						break;
						
					case ($this->site . '/lodki/splav/' ) : 
						$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						break;
						
					case ($this->site . '/lodki/tent/' ) : 
						$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'] . '@@Тенты для лодок ' . $product['manufacturer'];
						break;
						
					case ($this->site . '/lodki/greb/' ) : 
						$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Гребные лодки';
						$product['vendor_category'][]  = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
						break;
				
					case ($this->site . '/palatki/p-5-mest/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Пятиместные';
						break;
				
					case ($this->site . '/palatki/p-4-mesta/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Четырехместные';
						break;
				
					case ($this->site . '/palatki/p-3-mesta/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Трехместные';
						break;
				
					case ($this->site . '/palatki/p-2-mesta/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Двухместные';
						break;
				
					case ($this->site . '/palatki/p-2-mesta/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Двухместные';
						break;
				
					case ($this->site . '/palatki/tenty/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Туристические тенты';
						break;
				
					case ($this->site . '/palatki/banja/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Походные бани (туристические)';
						break;
				
				
					case ($this->site . '/palatki/palatkadlyaribalki/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Палатки@@Для зимней рыбалки';
						break;
				
					case ($this->site . '/spalnie-meshki/econom/' ) : 
						
					case ($this->site . '/spalnie-meshki/lubitelskie/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Спальные мешки@@Любительские';
						break;
				
					case ($this->site . '/spalnie-meshki/prof/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Спальные мешки@@Профессиональные';
						break;
				
					case ($this->site . '/spalnie-meshki/press-m/' ) : 
						$product['vendor_category'][]  = 'Товары для туризма@@Спальные мешки@@Компрессионные';
						break;
				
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
	
	$Parser = new UrexParser('urex.ru', 'https://www.urex.ru');
	
	$Parser->exec();
