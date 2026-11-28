<?php
	
	class Category {
		
		private $cache_filename; 
		
		private $db_connection; 
				
		// private $aliases = []; 
		
		public function __construct ($filename, $db_connection) {
			$this->cache_filename = $filename;
			$this->db_connection = $db_connection;
		}
		
		public function make_cats() {
			// j(unserialize(file_get_contents($file_name)));
			$data = unserialize(file_get_contents($this->cache_filename));
			if(!is_array($data)){
				throw new CException('нет данных для занесения');
			}
			$cats = (array_filter((array_column($data, 'vendor_category'))));
			$categories = [];
			foreach($cats as $cat){
				
				$categories = array_merge($categories, $cat);
				
			}
			$categories  = array_unique($categories);
			// j($categories);
			foreach($categories as $category){
				$this->save_category($category);
			}
			
			return true;
			
		}
		
		
		private function save_category($path, $parent_id = 0) {
			
			// j($path,0);
			$path = explode('@@', $path);
			$length = count($path);
			// j(func_get_args(), 0);
			$cat = array_shift($path);
			// j($parent_id, 0);
			// $cat = isset($this->aliases[$cat]) ? $this->aliases[$cat] : $cat;
			
			$query = "SELECT c.category_id FROM oc_category_description cd join oc_category c using(category_id) where cd.name = '$cat'";
			
			if($parent_id) {
				
				$query .= " AND c.parent_id = $parent_id";
				
			}
			
			$result = mysqli_query($this->db_connection, $query);
			if(!$result) {
				throw new Exception(mysqli_error($this->db_connection) . ' Запрос ' . $query);
			}
			if(mysqli_num_rows($result)){
				$cat_id = mysqli_fetch_assoc($result)['category_id'];
				Parser::j( "Существует категория $cat - " . $cat_id, 0); 
				// return;
			}
			else {
				$query = 'INSERT INTO oc_category VALUES(null,"",'.$parent_id.',"",0,"fa none","",0,2,0,1,NOW(),NOW())';
				mysqli_query($this->db_connection, $query);
				$cat_id = mysqli_insert_id($this->db_connection);
				$title = 'Купить ' . $cat  . ' в Новосибирске';
				$query = "INSERT INTO oc_category_description VALUES($cat_id, 1, '$cat', '', '$title', '$cat', '', '')";
				mysqli_query($this->db_connection, $query);
				mysqli_query($this->db_connection, "INSERT INTO oc_category_to_layout VALUES($cat_id, 0, 0)");
				mysqli_query($this->db_connection, "INSERT INTO oc_category_to_store VALUES($cat_id, 0)");
				Parser::j( "Добавили категорию " . $cat, 0); 
			}
			
			$level = 0;
			$query = "SELECT * FROM `oc_category_path` WHERE category_id = '" . (int)$parent_id . "' ORDER BY `level` ASC";
			$result = mysqli_query($this->db_connection, $query);
			$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
			foreach ($rows as $result) {
				mysqli_query($this->db_connection, "INSERT IGNORE INTO `oc_category_path` SET `category_id` = '" . (int)$cat_id . "', `path_id` = '" . (int)$result['path_id'] . "', `level` = '" . (int)$level . "'");
				
				$level++;
			}
			
			mysqli_query( $this->db_connection, "INSERT IGNORE INTO `oc_category_path` SET `category_id` = '" . (int)$cat_id . "', `path_id` = '" . (int)$cat_id . "', `level` = '" . (int)$level . "'");
			
			
			if( $length > 1 ){
				$path = implode('@@',$path);
				// j("\tСледующая категорию $path", 0);
				$this->save_category($path, $cat_id);
			}
		}
	}	