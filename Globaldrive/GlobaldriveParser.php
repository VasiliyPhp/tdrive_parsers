<?php
	
	require '../Parser.php';
	
	class GlobaldriveParser extends Parser {
		
		public function grab(){
		
			$needle_cats = [
				'/novosibirsk/catalog/mototekhnika/kvadrotsikly/sharmax/',
				'/catalog/aktivnyy-otdykh/sup-doski/',
				'/novosibirsk/catalog/mototekhnika/snegokhody/sharmax/',
			];
			foreach($needle_cats as $cat) {
			
				$this->get_content($this->site . $cat);
				
			}
		}
		
		private function get_content ($url) {
		
			$doc = phpQuery::newDocumentHtml(file_get_contents($url));
			$this->j($doc->__toString());
		
		}
		
	}
	
	$Parser = new GlobaldriveParser('globaldrive.ru', 'https://globaldrive.ru');
	
	$Parser->exec();
	