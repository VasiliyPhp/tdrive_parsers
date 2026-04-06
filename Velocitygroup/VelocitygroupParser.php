<?php
	
	require '../Parser.php';
	
	class VelocitygroupParser extends Parser {
		private $props = [];
		
		public function grab(){
			$cat_doc = phpQuery::newDocumentHtml(file_get_contents($this->site));
			$needle_cats = []; pq('.category-list__cat')->length; j("".pq('.category-list__cat')."");
			foreach( pq('.category-list__cat') as $cat) {
				if( trim(pq('category-list__cat-name', $cat)->text()) == "Мототехника" ) {
					foreach( pq('.category-list__cat-list>.category-list__item', $cat ) as $needle_cat ) {
						$needle_cats[] = pq('a', $needle_cat)->attr('href');
					}
				}
			}
			j($needle_cats);
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			// $category = trim(pq('.t-title div')->text());
			// $this->j(pq('#rec713645265')->html());
			foreach(pq('#rec564748927 a[role="menuitem"]') as $product_item) {
				
				
				$product = [];
				
				$product['link'] = $this->site . pq($product_item)->attr('href');
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// echo $good_doc; die;
				// $this->j($product['link']);
				// sleep(1);
				
				$product['manufacturer'] = 'Venom';
				
				$product['name'] = trim(pq('title')->text());
				
				$product['sku'] = $product['model'] = trim(pq("[field='tn_text_1701934521327']")->text());
				$product['h1'] = $product['name'];
				
				$product['title'] = 'Купить квадроцикл с большими колесами | ' . $product['name']  . ' цена, характеристики, описание, отзывы';
				
				$product['stock'] = 1;
				
				$product['vendor'] = $this->vendor;
				
				$product['price'] =  intval(preg_replace('/\D/', '', (pq("[field='tn_text_1701935088263'],[field='tn_text_1709626002454'],[field='tn_text_1709628224556']")->text())));
				
				$product['short_description'] = pq('[field="tn_text_1701935183234"]')->text();
				$description = ''; 
				$_description = pq('[field="tn_text_1701935969925"],[field="tn_text_1701936026458"],[field="tn_text_1701936046288"]');
				
				foreach( $_description as $desc_block ) { 
					$new_text = pq($desc_block)->html();
					$description .= '<p>' . $new_text . '</p>';
					
				}
				$description .= pq('.t-descr_sm')->html();
				// $description .= pq('')->html();
				// $description .= pq('')->html();
				$description .= pq('#form717721059 .t-input-group')->html();
				
				$product['description'] =  $description;
				
				$product = array_map('trim', $product);
				
				$js = pq("[data-elem-id='1702005660654']")->text();
				$opt_matches = [];
				preg_match('/\[.*kwadro.*\]/m', pq('')->html(), $opt_matches);
				$a_options = json_decode( $opt_matches[0], 1 );
				// j($a_options);
				$product['opt'] = [];
				foreach( $a_options as $i_opt ) {
					
					if( isset($i_opt['li_label']) ) {
					
						// j($i_opt,0);continue;
						list($opt_name, $opt_price) = explode( '=', $i_opt['li_label'] );
						$opt_price = floatval($opt_price);
						$opt_name = trim( explode('(', $opt_name)[0] );
						$product['opt'][] = ['Дополнительное оборудование', preg_replace('/^('.mb_chr(160).'|'.mb_chr(32).')+/', '',$opt_name), $opt_price, 'checkbox'];
						// j($opt_name = preg_replace('/^('.mb_chr(160).'|'.mb_chr(32).')+/', '',$opt_name), 0);
						// j(mb_ord($opt_name), 0);
					}
					elseif(isset($i_opt['li_title'] ) && $i_opt['li_title'] == 'Цвет') {
						// j($i_opt,0);continue;
						$a_opt_color = explode("\n", $i_opt['li_variants']);
						// j($opt_color);
						foreach( $a_opt_color as $i_color_opt) {
							list($opt_name, $opt_price) = explode( '=', $i_color_opt );
							$opt_price = floatval($opt_price);
							$opt_name = trim( explode('(', $opt_name)[0] );
							$product['opt'][] = ['Цвет', str_replace(mb_chr(160), '',$opt_name), $opt_price, 'radio'];
						}
					}
				}
				
				$product['img'] = [];
				// echo pq('#rec713687198'); die;
				$count_imgs = 0;
				foreach( pq('[imgfield="tn_img_1701934485976"],[imgfield="tn_img_1701935832632"],[imgfield="tn_img_1701935833581"],[imgfield="tn_img_1701935806675"]') as $img)	{
					
					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = pq($img)->attr('data-original');
					$product['img'] = array_unique($product['img']);
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				
				// $this->j($product,0);continue;
				
				$product['props'] = [];
				$props = [];
				$props = [
				'Двигатель' => trim( pq( '[field="tn_text_1701936219126"],[field="tn_text_1709628299491"]' )->text() ),
				'Мощность мотора, л.с.'=>floatval( trim( pq( '[field="tn_text_1701935065982"],[field="tn_text_1709626002449"],[field="tn_text_1709628224545"]' )->text() ) ),
				'Тип коробки передач'=>trim( pq( '[field="tn_text_1701936258737"],[field="tn_text_1709628299499"]' )->text() ),
				'Тип управления'=>trim( pq( '[field="tn_text_1701936261951"],[field="tn_text_1709628299524"]' )->text() ),
				'Тормоза передние/задние'=>trim( pq( '[field="tn_text_1701936501786"],[field="tn_text_1709628299539"]' )->text() ),
				'Шины'=>trim( pq( '[field="tn_text_1701936534958"],[field="tn_text_1709628299564"]' )->text() ),
				'Мосты'=>trim( pq( '[field="tn_text_1701936600011"],[field="tn_text_1709628299552"]' )->text() ),
				'Грузоподъемность, кг'=>floatval( trim( pq( '[field="tn_text_1701934852236"],[field="tn_text_1709626002423"],[field="tn_text_1709628224511"]' )->text() ) ),
				'Вес (кг)'=>floatval( trim( pq( '[field="tn_text_1701935115093"],[field="tn_text_1709626002459"],[field="tn_text_1709628224563"]' )->text() ) ),
				'Габаритные размеры'=>trim( pq( '[field="tn_text_1701936532649"], [field="tn_text_1709628299552"]' )->text() ),
				
				
				
				];
				
				foreach($props as $key=>$prop) {
					
					// $prop_name = ($key);
					// $prop_name = $props_aliases[$prop_name] ?? $prop_name;
					// $prop_val = ($prop);
					
					$product['props'][$key] = [$key, $prop];
				}
				// $this->j($product);continue;
				$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
				$product['tag'] = ['Вездеход, Полный привод, Квадроцикл, Venom, Большие колеса, 4WD'];
				
				if(!count($product['vendor_category'])) {
					// $this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
				}
				
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
				
				
			}
			// j('ищем другую страницу',0);
			// $next_page = $doc->find('.page-link.-next');
			// if($next_page->length){
				// $href = $next_page->attr('href');
				// $doc->unloadDocument();
				// Parser::j('Следующая страница - ' . $href, 0);
				// $this->get_content($href);
			// }
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new VelocitygroupParser('velocitygroup.ru', 'https://velocitygroup.ru');
	
	$Parser->exec();
