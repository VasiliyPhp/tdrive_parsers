<?php
	
	require '../Parser.php';

	class Tehnopolimer43Parser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/modeli/',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			
		}
		
		private function get_content ($cat_url) {
			// $this->j('категория ' . $cat_url, 0);
			$content = file_get_contents($cat_url);
				
			$doc = phpQuery::newDocumentHtml($content);
			
			foreach(pq('a.models-page__item') as $link) {
// continue;
				// sleep(1);
				$_name = mb_strtolower(pq($link)->text());
				
				$product = [];	
				
				$product['link'] = pq($link)->attr('href');
				$this->j($product['link'], 0);
			// continue;
			// echo file_get_contents($product['link']); die;
				$content = file_get_contents($product['link']);
				$good_doc = phpQuery::newDocumentHtml($content );

				// $this->j($good_doc->__toString());
				
				$product['sku'] = $product['model'] = pq('h1.item-title')->text();
				$product['name'] = 'Лодка ' . $product['sku'];
				if(!$product['name']) {
					$this->j('нет названия - ' . $product['link'],0);
					$good_doc->unloadDocument();
					continue;
				
				}
				pq('.boat__price span')->remove();
				$product['price'] =  intval(preg_replace('/\D/', '', pq('.boat__price')->text()));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
				
				}
				
				$product['h1'] = $product['name'];
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				// $product['category'] = '';
				// $this->j($product);continue;
				
				$description = pq('.boat__descr')->html();
				
				
				$product['description'] = $description;
				$product['manufacturer'] = 'Swimmer';
				$dops = [];
				if( $dop_link = pq('a#dopobor')->attr('href') ) {
					$dops = $this->get_dop($dop_link);
					$good_doc = phpQuery::newDocumentHtml($content );
				}
				if( !is_dir(realpath(dirname(__FILE__)) . '/cache') ) {
					mkdir(realpath(dirname(__FILE__)) . '/cache', 0777, true);
				}
				$dops_html = '';
				if(count($dops)) {

					$dops_html = '<div class="table-responsive" style="-webkit-column-break-inside:avoid;page-break-inside:avoid;break-inside:avoid">
					<table class="table table-bordered table-hover"><tr><th colspan=4>Дополнительные аксессуары к лодке ' . $product['model'] . '</th></tr>';
					foreach($dops as $dop ) {
						$img = '';
						if($dop['image']) {
							// $type = pathinfo($dop['image'], PATHINFO_EXTENSION);
							// $img_path = $dop['image'];
							// $cache_img = realpath(dirname(__FILE__)) . '/cache/' . base64_encode($img_path);
							// if( file_exists($cache_img) ) {
								// $img_content = file_get_contents($cache_img);
							// }
							// else {
								// $img_content =  file_get_contents($img_path);
								// file_put_contents($cache_img, $img_content);
							// }
							// $base64 = 'data:image/' . $type . ';base64,' . base64_encode($img_content);
							$img = '<img src="' . $dop['image'] . '" class="img-thumbnail" title="' .  $dop['name'] . '" style="max-height:150px;max-width:150px"/>';
						}
						$dop['price'] = $dop['price'] ? $dop['price'] . '&nbsp;р.' : '';
						$dops_html .= "<tr>\r\n";
							$dops_html .= '<td class="text-center">' . $img . '</td>';
							$dops_html .= '<td class="text-left">' . $dop['name'] . '</td>';
							$dops_html .= '<td class="text-left">' . $dop['description'] . '</td>';
							$dops_html .= '<td class="text-right">' . $dop['price'] . '</td>';
							
						$dops_html .= "</tr>\r\n";
						
					}
					$dops_html .= "</table></div>\r\n";
					$product['description'] .= $dops_html;
				}
				$extra_desc = pq('.boat-specifications__box:eq(1)');
				if( $extra_desc->length ) {
					$product['description'] .= $extra_desc->html();
				}
				// $this->j($dops_html);continue;
				// $this->j($product);continue;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.swiper-slide a[data-src]') as $img)	{
					
					$product['img'][] = pq($img)->attr('data-src');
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
					'Вес лодки, кг'=>'Вес (кг)',
					'Вес (комплект), кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Высота транца, мм (+/-)'=>'Высота транца, мм',
					'Высота транца'=>'Высота транца, мм',
					'Высота борта на миделе, мм'=>'Высота борта на миделе, см',
					'Максимальная грузоподъемность'=>'Грузоподъемность, кг',
					'Грузо-подъемность, кг'=>'Грузоподъемность, кг',
					'Диаметр баллона'=>'Диаметр баллона, см',
					'Диаметр борта, м'=>'Диаметр борта (см)',
					'Длина наибольшая'=>'Длина, см',
					'Длина кокпита (мм)'=>'Длина кокпита, см',
					'Длина кокпита'=>'Длина кокпита, см',
					'Длина кокпита, м'=>'Длина кокпита, см',
					'Длина лодки (см)'=>'Длина, см',
					'Длина габаритная, мм'=>'Длина, см',
					'Кол-во гермоотсеков'=>'Kоличество гермоотсеков',
					'Максимальная мощность мотора л.с.'=>'Мощность мотора, л.с.',
					'Масса лодки в комплекте, кг'=>'Вес (кг)',
					'Макс. мощность мотора, л.с.'=>'Мощность мотора, л.с.',
					'Мощность двигателя, л.с.(max)'=>'Мощность мотора, л.с.',
					'Макс мощность ПЛМ, л.с.'=>'Мощность мотора, л.с.',
					'Максимальная мощность мотора'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Максимальное кол-во людей на борту'=>'Пассажировместимость',
					'Пассажировместимость, чел'=>'Пассажировместимость',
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
					'Ширина габаритная, мм'=>'Ширина, см',
					'Ширина (мм)'=>'Ширина, см',
					'Ширина кокпита (мм)'=>'Ширина кокпита, см',
					'Ширина кокпита'=>'Ширина кокпита, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Ширина,м'=>'Ширина, см',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('.boat-specifications__box:eq(0) li') as $key=>$prop) {
					
					$prop_val = trim(pq('span', $prop)->remove()->text());
					$prop_name = trim(pq($prop)->text());
					
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if( in_array($prop_name, ['Длина, см','Ширина, см', 'Высота борта на миделе, см']) ) {
						$prop_val = floatval(str_replace(',','.',$prop_val)) / 10;
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;
		
				
				$product['vendor_category'][]  = 'Лодки и катера@@Лодки SWIMMER';
				
				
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
			
			$next_page = $doc->find('.pagination li.active')->next('li');
			if($next_page->length){
				$href = $next_page->find('a')->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
		private function get_dop($link) {
			
			$doc123 = phpQuery::newDocumentHtml(file_get_contents($link));
			
			$dops = [];
			
			foreach( pq('.configurator__model') as $dop )  {
				// echo '#' . pq('a.configurator__model-img')->attr('data-modal-id') . ' .modal-info__title p' ;
				// echo pq('#' . pq('a.configurator__model-img')->attr('data-modal-id')); die;
				$dops[] = [
					'name'=>pq('.configurator__model-name', $dop)->text(),
					'image'=>pq('a.configurator__model-img>img', $dop)->attr('src'),
					'price'=>pq($dop)->attr('data-modelprice'),
					'description'=>pq('#' . pq('a.configurator__model-img',$dop )->attr('data-modal-id') . '  p')->text(),
				];
			}
			
			$doc123->unloadDocument();
			return $dops;
		}
		
	}
	
	$Parser = new Tehnopolimer43Parser('tehnopolimer43.ru', 'https://tehnopolimer43.ru');
	
	$Parser->exec();
