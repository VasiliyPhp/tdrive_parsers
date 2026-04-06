<?php
	
	function edit_price() {
		try {
			$data = unserialize(file_get_contents(CACHE_FILE));
			// j($data);
			if(!$data){
				j('Нечего обновлять');
			}
			$db = require './../db.php';
			
			/* добавление товаров*/
			
			foreach($data as $p){
				
				// Проверяем существует ли товар
				$query ='SELECT p.product_id as product_id, p.price as price FROM oc_product_description pd JOIN oc_product p USING (product_id) where name = "' . mysqli_real_escape_string($db,$p['name']) . '" ';
				if(isset($p['model'])){
					$query .= ' and p.model = "' . mysqli_real_escape_string($db,$p['model']) . '"';
				}
				$result = mysqli_query($db, $query);
				
				if(!$result) {
					throw new Exception(mysqli_error($db) . ' Запрос ' . $query);
				}
				
				// Если товар существует
				if(mysqli_num_rows($result)) {
					$row = mysqli_fetch_assoc($result);
					$product_id = $row['product_id'];
					
					$price = (float)$row['price'];
					if($p['price'] && $p['price'] != $price){
						j($p['name'] . ' - ' . $p['price'] . ' <> ' . $price .  ' - ЦЕНА ОБНОВЛЕНА = ' . $p['price'], 0);
						$query ='DELETE oc_product_discount, oc_product_special FROM oc_product_discount, oc_product_special  WHERE oc_product_special.product_id = ' . $product_id . ' and  oc_product_discount.product_id = ' . $product_id;
						$result = mysqli_query($db, $query);
						if(!$result) {
							throw new Exception(mysqli_error($db) . ' Запрос ' . $query);
						}
						$query ='UPDATE oc_product SET price = "' . $p['price'] . '" WHERE product_id = ' . $product_id;
						$result = mysqli_query($db, $query);
						if(!$result) {
							throw new Exception(mysqli_error($db) . ' Запрос ' . $query);
						}
					}
					else {
						// j('Цены одинаковые ' . $p['name'], 0);
					}
					
				}
				
			}
			
		}
		catch (Exception $e) {
			
			echo $e->getMessage() . ' на  ' . $e->getLine() . ' строке';
			
		}
		j('Цены обновлены');
		
	}		