
<?php
	class MarlinMotorsProduct {
		
		private $cache_filename; 
		
		private $db_connection;
		
		private $registry;
		
		public $count_add = 0;
		
		public $count_del = 0;
		
		public $count_price_change = 0;
		
		public function __construct ($filename, $db_connection, $registry) {
			$this->cache_filename = $filename;
			$this->db_connection = $db_connection;
			$this->registry= $registry;
		}
		
		public function record_goods(){
			
			Parser::j('Начало занесения товаров', 0);
			$data = unserialize(file_get_contents($this->cache_filename));
			// Parser::j($data);
			$vendor = $data[0]['vendor'];
			
			$existed_products = $this->get_vendor_product($vendor);
			// Parser::j($existed_products);
			$data = $this->edit_products($existed_products, $data);
			// Parser::j($data);
			
			/* Добавление опций */
			/*
			$prod_opts = array_column($data, 'opt');
			$opts = [];
			foreach($prod_opts as $po){
				foreach($po as $_o){
					$opts[] = ['type'=>$_o[3],'name'=>$_o[0] ];
				}
			}
			$opts = array_unique($opts,0);
			// j($opts);
			$options = [];
			foreach($opts as $opt) {
				
				$query = "SELECT option_id FROM oc_option_description where name = '$attr'";
				
				$result = mysqli_query($this->db_connection, $query);
				
				if(! $result ){
					throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
				}
					
				// если не найдено опции с таким именем то вставляем новый опцию
				if(!$result->num_rows){
					
					$query = "INSERT into oc_option_description (language_id, name) VALUES(1,{$opt['name']})";
					
					if(!mysqli_query($this->db_connection, $query)) {
						throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
					}
					$opt_id = mysqli_insert_id($this->db_connection);

					$query = "INSERT into oc_option VALUES($opt_id, {$opt['type']}, 0, 0)";
					if(!mysqli_query($this->db_connection, $query)) {
						throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
					}
				}
				else {
					
					$attr_id = mysqli_fetch_assoc($result)['attribute_id'];
					
				}
				$attributes[$attr] = $attr_id;
				// $attr = [$attr, $attr_id];
				
			}
			
			/* Конец Добавление опций */
			
			/* добавление аттрибутов*/
			$prod_attrs = array_column($data, 'props');
			
			$attrs = [];
			foreach($prod_attrs as $pa){
				foreach($pa as $_a){
					$attrs[] = $_a[0];
				}
			}
			
			$attrs = array_unique($attrs);
			$attributes = [];
			foreach($attrs as $attr) {
				
				$query = "SELECT attribute_id FROM oc_attribute_description where name = '$attr'";
				
				$result = mysqli_query($this->db_connection, $query);
				
				// если запрос без ошибок
				if($result ){
					
					// если не найдено аттрибута с таким именем то вставляем новый аттрибут
					if(!$result->num_rows){
						
						$query = "INSERT into oc_attribute (attribute_group_id, sort_order) VALUES(7,0)";
						
						if(!mysqli_query($this->db_connection, $query)) {
							throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
						}
						$attr_id = mysqli_insert_id($this->db_connection);
						// echo $query
						$query = "INSERT into oc_attribute_description VALUES($attr_id, 1, '$attr')";
						if(!mysqli_query($this->db_connection, $query)) {
							throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
						}
					}
					else {
						
						$attr_id = mysqli_fetch_assoc($result)['attribute_id'];
						
					}
					$attributes[$attr] = $attr_id;
					// $attr = [$attr, $attr_id];
				}
				
			}
			
			/* КОНЕЦ добавление аттрибутов */
			
			
			/* добавление товаров*/
			
			foreach($data as $p){
				
				Parser::j('Работаем с товаром ' . $p['name'], 0);
				
				// проверяем существование товара по названию и поставщику, если есть - пропускаем.
				$vendor = mysqli_real_escape_string($this->db_connection, (isset($p['vendor']) ? $p['vendor'] : ''));
				$name =  mysqli_real_escape_string($this->db_connection, $p['name']);
				
				$query = "SELECT pd.name FROM oc_product_description AS pd JOIN oc_product AS p USING(product_id) WHERE pd.name = '$name' AND p.jan = '$vendor'";
				
				if(!($result = mysqli_query($this->db_connection, $query))) {
					throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
				}
				if($result->num_rows) {
					continue;
				}
				
				// сохраняем главную картинку
				$category = is_array($p['vendor_category']) ? $p['vendor_category'][0] : $p['vendor_category'];
				$category = explode('@@', $category);
				$category = array_pop($category);
				if(count($p['img'])){
					$image = $this->save_img(array_shift($p['img']), $p['name'], $category);
				}
				
				// 	Начало проверки производителя, если нет, добавление нового.
				$manufacturer_id = 0;
				if(isset($p['manufacturer'])){
					$manufacturer_name = mysqli_real_escape_string($this->db_connection, htmlspecialchars($p['manufacturer']));
					$query = "SELECT manufacturer_id FROM oc_manufacturer_description where name = '" . $manufacturer_name . "'  limit 1";
					// j($query,0);
					$result = mysqli_query($this->db_connection, $query);
					if(!$result) {
						throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
					}
					if(mysqli_affected_rows($this->db_connection)){
						$manufacturer_id = mysqli_fetch_assoc($result)['manufacturer_id'];
						// j('Производитель существует ' . $p['manufacturer']);
					}
					else {
						// j('Производитель отсутствует ' . $p['manufacturer']);
						$query = "INSERT INTO oc_manufacturer VALUES(null, '" . $manufacturer_name . "', null, 0)";
						mysqli_query($this->db_connection, $query);
						$manufacturer_id = mysqli_insert_id($this->db_connection);
						$query = "INSERT INTO oc_manufacturer_description VALUES($manufacturer_id, 1, '$manufacturer_name', '', '$manufacturer_name', '', '', '')";
						// j($query,1);
						mysqli_query($this->db_connection, $query);
						$query = "INSERT INTO oc_manufacturer_to_store VALUES($manufacturer_id, 0)";
						mysqli_query($this->db_connection, $query);						
					}
				}
				
				//--Конец проверки производителя
				
				// сохраняем в oc_product
				Parser::j('сохраняем ' . $p['name'], 0);
				$sku = mb_substr(mysqli_real_escape_string($this->db_connection, (isset($p['sku']) ? $p['sku'] : '')), 0, 64);
				$model = mb_substr(mysqli_real_escape_string($this->db_connection, (isset($p['model']) ? $p['model'] : '')), 0, 64);
				$ean = mysqli_real_escape_string($this->db_connection, (isset($p['vendor_category']) ? (is_array($p['vendor_category'])? $p['vendor_category'][0] : $p['vendor_category'] ) : ''));
				$jan = $vendor;
				$stock = $p['stock'] ?? 1;
				$price = $p['price'] ?? 0;
				$weight = $p['props']['Вес (кг)'] ?? 0;
				$stock_status = 6;
				// $stock_status = $price ? 7 : 10;
				$query = "INSERT INTO oc_product values(null,'$model', '$sku', '', '$ean', '$jan', '', '', '',
				$stock,$stock_status,'$image', $manufacturer_id,1,0,{$price},0,0,now(),$weight,1,0,0,0,1,1,1,1,1,1,now(),now())";
				if(!mysqli_query($this->db_connection, $query)) {
					throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
				}
				$prod_id = mysqli_insert_id($this->db_connection);
				$this->count_add++;
				// сохраняем в oc_product_description
				// j('сохраняем в oc_product_description',0);
				
				$name = mysqli_real_escape_string($this->db_connection, $p['name']);
				$h1 = mysqli_real_escape_string($this->db_connection, isset($p['h1']) ? $p['h1'] : $p['name']);
				$title = mysqli_real_escape_string($this->db_connection, isset($p['title']) ? $p['title'] : $h1);
				$description = mysqli_real_escape_string($this->db_connection, isset($p['description']) ? $p['description'] : '' );
				$tag = mysqli_real_escape_string( $this->db_connection, isset($p['tag']) ? implode(',', $p['tag']) : '' );
				$short_description = mysqli_real_escape_string($this->db_connection, isset($p['short_description']) ? $p['short_description'] :'');
				$query = "INSERT INTO oc_product_description VALUES($prod_id, 1, '$name', '$description', '$short_description','$tag','$title','$h1','','')";
				if(!mysqli_query($this->db_connection, $query)) {
					throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
				}
				
				// сохраняем в oc_product_image
				// j('сохраняем в oc_product_image',0);
				foreach($p['img'] as $key => $img){
					$img = $this->save_img($img, $p['name'] . "-$key", $category);
					if(!$img){
						continue;
					}
					$query = "INSERT INTO oc_product_image VALUES(null,$prod_id,'$img',0,'')";
					if(!mysqli_query($this->db_connection, $query)) {
						throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
					}
				}
				
				// сохраняем в oc_product_attribute
				// j('сохраняем в oc_product_attribute',0);
				// j($p['props'],0);
				// $p['props'] = array_unique($p['props']);
				// j($p['props'],0);
				if(isset($p['props'])) {
					foreach($p['props'] as $key => $prop){
						// j($prop,0);
						$query = "INSERT IGNORE INTO oc_product_attribute VALUES($prod_id, {$attributes[$prop[0]]}, 1,'" . mysqli_real_escape_string($this->db_connection, $prop[1]) . "')";
						if(!mysqli_query($this->db_connection, $query)) {
							throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
						}
					}
				}
				
				// сохраняем в oc_product_to_store и oc_product_to_layout
				// j('сохраняем в oc_product_to_store и oc_product_to_layout',0);
				if(!mysqli_query($this->db_connection, "INSERT INTO oc_product_to_store VALUES($prod_id,0)")) {
					throw new Exception(mysqli_error($this->db_connection));
				}
				if(!mysqli_query($this->db_connection, "INSERT into oc_product_to_layout VALUES($prod_id,0,0)")) {
					throw new Exception(mysqli_error($this->db_connection));
				}
				
				/* //Проверка, существует ли категория
					echo $query = "SELECT count(*) as total, category_id FROM oc_category_description where name = '{$p['category']}'";
					$result = mysqli_query($this->db_connection, $query);
					if(!$result) {
					throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
					}
					
					if(!mysqli_affected_rows($this->db_connection)){
					throw new Exception('КАТЕГОРИЯ ' . $p['category'] . ' НЕ СУЩЕСТВУЕТ!!!!');
					}
					$result = mysqli_fetch_assoc($result);
					if($result['total'] > 1 ) {
					
					j('Категорий с названием ' . $p['category'] . ' больше одной', 0);
					
				} */
				if(isset($p['vendor_category'])) {
					$main_cat_isset = 0;
					foreach($p['vendor_category'] as $vendor_category){
						$vendor_categories = explode('@@', $vendor_category);
						// j($vendor_categories);
						foreach($vendor_categories as $key => $v_cat){
							$cat = mysqli_real_escape_string($this->db_connection, $v_cat);
							$parent_cat = isset($vendor_categories[$key-1]) ? mysqli_real_escape_string($this->db_connection, $vendor_categories[$key-1]) : null;
							if($parent_cat) {
								$query = "SELECT c.category_id from oc_category c join oc_category_description cd using( category_id ) where cd.name = '$cat' and c.parent_id = (SELECT category_id from oc_category_description where name = '$parent_cat' LIMIT 1)";
							}
							else {
								$query = "SELECT c.category_id from oc_category c join oc_category_description cd using( category_id ) where cd.name = '$cat'";
							}
							$result = mysqli_query($this->db_connection, $query);
							$category_id = mysqli_fetch_assoc($result)['category_id'];
							// j($category_id,0);
							if(!$category_id){
								// Parser::j($query,0);
								continue;
							}
							$main_cat = 0;
							if(!$main_cat_isset) {
								if($key === count($vendor_categories) - 1){
									$main_cat_isset = $main_cat = 1;
								}
							}
							$query = "INSERT IGNORE INTO oc_product_to_category VALUES($prod_id, $category_id, $main_cat)";
							// j($query,0);
							$result = mysqli_query($this->db_connection, $query);
							if(!$result) {
								throw new Exception($query . ' - ' . mysqli_error($this->db_connection));
							}
						}
					}
				}
				
				
				
			}
			
			/* КОНЕЦ добавление товаров*/			
		}
		
		
		// проверка существования товаров
		private function edit_products($existed_products, $data) {
			
			$new_products = array_column( $data, null,'name');
			// Parser::j($new_products);			
			foreach($existed_products as $exp) {
				// Parser::j($exp['name'],0);
				
				if(isset($new_products[$exp['name']]['stock'])) {
					$this->set_stock($exp['product_id'], $new_products[$exp['name']]['stock']);
				}
				// Parser::j($new_products[$exp['name']]['price'],0);
				
				Parser::j( 'проверяем - ' . $exp['name']  ,0);
				// если товар не существует у поставщика, удаляем этот товар с сайта
				if( !array_key_exists($exp['name'], $new_products ) ) {
					Parser::j( $exp['name']  . ' - устаревший ',0);
					// if(!array_search($exp['name'], array_column( $new_products, 'name'))) {
					
					$this->registry->get('load')->model('catalog/product');
					// $this->registry->get('model_catalog_product')->deleteProduct($exp['product_id']);
					// $this->set_new_price($exp['product_id'], 0);
					$this->set_stock($exp['product_id'], 0);
					$this->count_del++;
				} // иначе корректируем цены
				else {	
					Parser::j( $exp['name']  . ' - существующий товар, проверяем цену ',0);
					$this->registry->get('load')->model('catalog/product');
					$product = $this->registry->get('model_catalog_product')->getProduct($exp['product_id']);
					$_price = $product['price'];
					$price_disc = $this->registry->get('model_catalog_product')->getProductDiscounts($exp['product_id'])[0]['price'] ?? 0;
					$price_spec = $this->registry->get('model_catalog_product')->getProductSpecials($exp['product_id'])[0]['price'] ?? 0;
					$old_price = min(array_filter([$_price,$price_disc,$price_spec]));
					$product_id = $product['product_id'];
					$new_price = $new_products[$exp['name']]['price'];
					
					// ...ставим в наличие... 
					$this->set_stock($exp['product_id'], 1);
						
					// сохраняем главную картинку
					$new_product = $new_products[$exp['name']];
					if(count($new_product['img'])){
					// Parser::j($new_product);
						$category = is_array($new_product['vendor_category']) ? $new_product['vendor_category'][0] : $new_product['vendor_category'];
						$category = explode('@@', $category);
						$category = array_pop($category);
						$image = $this->save_img(array_shift($new_product['img']), $new_product['name'], $category);
						$this->set_main_img($product_id, $image);
					}
					
					// если старая цена больше новой, делаем акцию
					if( $old_price > $new_price ) {
						
						Parser::j( $exp['name']  . ' - Цены не равны. Старая > Новая: ' . " $old_price > $new_price",0);
						$this->set_special_price($product_id, $new_price);
						$this->count_price_change++;
					}
					else {
						if( $old_price < $new_price ) {
							$this->count_price_change++;
						}
						Parser::j( $exp['name']  . ' - Цены равны или старая меньше. Удаляем акцию. Ставим новую. ' . " $old_price <= $new_price",0);
						$this->delete_special_price($product_id);
						$this->set_new_price($product_id, $new_price);
					}
					
				
				}
				
			}

			$existed_products = array_column( $existed_products, null,'name');
			foreach($new_products as $np) {
			
				if(array_key_exists($np['name'], $existed_products)) {
					foreach($data as $key=>$item) {
						if($item['name'] == $np['name']) {
							// Parser::j( $item['name']  . ' - СТАРЫЙ товар ',0);
							unset($data[$key]);
						}
					}
				} 
				else{
				
					Parser::j( $np['name']  . ' - новый товар ',0);
				
				}
				
			}

			return $data;
			
		}
		
		private function set_main_img($product_id, $img) {
			
			$query ='UPDATE oc_product SET image = "' . $img . '" WHERE product_id = ' . $product_id;
			// j('Сохраняне картинку ',0);
			// j($query,0);
			$result = mysqli_query($this->db_connection, $query);
			if(!$result) {
				throw new Exception(mysqli_error($this->db_connection) . '. Запрос ' . $query);
			}
		}
		
		private function set_stock($product_id, $stock) {
			
			$query ='UPDATE oc_product SET quantity = "' . $stock . '" WHERE product_id = ' . $product_id;
			$result = mysqli_query($this->db_connection, $query);
			if(!$result) {
				throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
			}
			
		}
		
		private function set_special_price($product_id, $special_price) {
		
		$this->delete_special_price($product_id);
		
		$query ='INSERT INTO oc_product_special VALUES(NULL, ' . $product_id . ', 1, 1, ' .$special_price . ', 0, 0)';
		$result = mysqli_query($this->db_connection, $query);
		if(!$result) {
			throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
		}
		
		
		}
		
		private function set_new_price($product_id, $new_price) {
			
			$this->delete_special_price($product_id);
			
			$query ='UPDATE oc_product SET price = "' . $new_price . '" WHERE product_id = ' . $product_id;
			$result = mysqli_query($this->db_connection, $query);
			if(!$result) {
				throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
			}
			
		}
		
		private function delete_special_price($product_id) {
			
			$query ='DELETE oc_product_discount FROM oc_product_discount WHERE oc_product_discount.product_id = ' . $product_id;
			$result = mysqli_query($this->db_connection, $query);
			if(!$result) {
				throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
			}
			$query ='DELETE oc_product_special FROM oc_product_special  WHERE oc_product_special.product_id = ' . $product_id;
			$result = mysqli_query($this->db_connection, $query);
			if(!$result) {
				throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
			}
			
			
		}
		
		private function delete_vendor_product($vendor){
			
			$this->registry->get('request')->get['filter_jan'] = $vendor;
			$this->registry->get('load')->controller('/extension/module/bulkpriceedit/deleteSelectedProducts');
			
			
		}
		
		private function get_vendor_product($vendor) {
			
			$this->registry->get('load')->model('catalog/product');
			return $this->registry->get('model_catalog_product')->getProducts(['filter_jan'=>$vendor]);
			
		}
		
		private function save_img($url, $name, $cat){
			// j([$url, $name,],0);
			$path = 'catalog/goods/' . $this->translate($cat);
			file_exists(DIR_IMAGE . $path) or mkdir(DIR_IMAGE . $path,0777,1);
			$ar_name = explode('.', $url);
			$ext = array_pop($ar_name);
			
			if(!$ext OR strpos($ext, '/') !== false ) {
				$ext = 'jpg';
			}
			if($ext == 'webp') {
				$ext = 'png';
			}
			$filename = $path . '/' . $this->translate($name) . '.' . $ext;
			// if(file_exists(DIR_IMAGE . $filename)) {
				// return $filename;
			// }
			
			$img_data = MarlinMotorsParser::_file_get_contents($url);
			
			if(!$img_data){
				return false;
			}
			
			$full_file_name = DIR_IMAGE . $filename;
			file_put_contents($full_file_name, $img_data);
			
			$img_info = getimagesize($full_file_name);
			
			if( $img_info[2] === IMAGETYPE_WEBP ) {
				$im = imagecreatefromwebp($full_file_name);

				// Сконвертировать его в jpeg-файл со 100%-качеством
				imagepng($im, $full_file_name, 5);
				imagedestroy($im);
			}
			
			// if (!in_array($img_info[2], array(IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF))  && (isset($img_info['mime']) && ($img_info['mime'] != 'image/svg+xml'))) { 
				// unlink($full_file_name);
				// return null;
			// }
			return $filename;
		}
		
		private function translate($string) {
			// j('translate',0); j($string,0);
			$rustolat = array(
			'жё' => 'zho',  // жёлоб -> zholob
			'жю' => 'zhu',  // жюри -> zhuri
			'чё' => 'cho',  // чёлка -> cholka
			'щё' => 'shcho',    // щётка -> shchotka
			'щ' => 'shch',
			'шю' => 'shu',  // парашют -> parashut
			'ч' => 'ch',
			'ц' => 'ts',
			'х' => 'kh',
			'ю' => 'yu',
			'я' => 'ya',
			'ё' => 'yo',
			'ж' => 'zh',
			'ш' => 'sh',
			'а' => 'a',
			'б' => 'b',
			'в' => 'v',
			'г' => 'g',
			'д' => 'd',
			'е' => 'e',
			'з' => 'z',
			'и' => 'i',
			'й' => 'j',
			'к' => 'k',
			'л' => 'l',
			'м' => 'm',
			'н' => 'n',
			'о' => 'o',
			'п' => 'p',
			'р' => 'r',
			'с' => 's',
			'т' => 't',
			'у' => 'u',
			'ф' => 'f',
			'ъ' => '',
			'ы' => 'y',
			'ьо' => 'io',   // бульон -> bulion
			'ь' => '',
			'э' => 'e',
			'шё' => 'sho',  // шёлк -> sholk
			);
			
			// j($string, 0);
			$callback_func = function($m) use ($rustolat){ 
				return $rustolat[$m[0]];
			};
			$obfuscated =  trim( mb_strtolower(preg_replace('/\s+/u', '-', preg_replace('/\W+/u', ' ', $string) )), '-');
			// j($obfuscated,0);
			$rustolat_re = '/'. implode("|", array_keys($rustolat)) .'/';
			// j($rustolat_re,0);
			$res = preg_replace_callback($rustolat_re, $callback_func, $obfuscated);
			// j($res);
			return $res;
		}
		
	}						