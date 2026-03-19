<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Principal extends CI_Controller{
	function __construct(){
		parent::__construct();
		header('Content-Type: application/json; charset=utf-8');
		header('Access-Control-Allow-Origin: *');
		header('Access-Control-Allow-Headers: Content-Type');
		header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

		if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
			exit;
		}
	}

	private function jsonResponse($sucesso, $dados = null, $mensagem = null, $statusCode = 200){
		if (!headers_sent()) {
			http_response_code($statusCode);
		}
		$payload = array(
			"sucesso" => (bool)$sucesso,
			"dados" => $dados
		);
		if ($mensagem !== null) {
			$payload["mensagem"] = $mensagem;
		}
		echo json_encode($payload);
	}

	private function pdo(){
		require APPPATH . 'config/database.php';
		$cfg = $db['default'];

		$dsn = 'mysql:host=' . $cfg['hostname'] . ';dbname=' . $cfg['database'] . ';charset=' . $cfg['char_set'];
		$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], array(
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		));
		return $pdo;
	}

	private function hasColumn(PDO $pdo, $table, $column){
		$stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
		$stmt->execute(array($table, $column));
		$row = $stmt->fetch();
		return isset($row['c']) && (int)$row['c'] > 0;
	}

	private function ensureSchema(PDO $pdo){
		if (!$this->hasColumn($pdo, 'projeto', 'nome')) {
			$pdo->exec("ALTER TABLE projeto ADD COLUMN nome VARCHAR(255) NULL AFTER id");
			$pdo->exec("UPDATE projeto SET nome = descricao WHERE nome IS NULL");
		}

		if (!$this->hasColumn($pdo, 'atividade', 'nome')) {
			$pdo->exec("ALTER TABLE atividade ADD COLUMN nome VARCHAR(255) NULL AFTER id");
			$pdo->exec("UPDATE atividade SET nome = descricao WHERE nome IS NULL");
		}

		if (!$this->hasColumn($pdo, 'atividade', 'projeto_id')) {
			$pdo->exec("ALTER TABLE atividade ADD COLUMN projeto_id BIGINT(20) NULL AFTER idProjeto");
			$pdo->exec("UPDATE atividade SET projeto_id = idProjeto WHERE projeto_id IS NULL");
			$pdo->exec("ALTER TABLE atividade ADD INDEX idx_projeto_id (projeto_id)");
			$pdo->exec("ALTER TABLE atividade ADD CONSTRAINT fk_atividade_projeto_id FOREIGN KEY (projeto_id) REFERENCES projeto(id)");
		}
	}
	
	public function povoar(){
		try {
			$pdo = $this->pdo();
			$this->ensureSchema($pdo);

			// cria projeto
			$stmt = $pdo->prepare("INSERT INTO projeto (nome, descricao) VALUES (?, ?)");
			$stmt->execute(array("Projeto 1", "Projeto 1"));
			$projetoId = (int)$pdo->lastInsertId();

			for($i=0;$i<10;$i++){
				$stmt2 = $pdo->prepare("INSERT INTO atividade (nome, descricao, projeto_id, idProjeto, dataCadastro) VALUES (?, ?, ?, ?, NOW())");
				$stmt2->execute(array("Atividade ".($i+1), "Descrição da atividade ".($i+1), $projetoId, $projetoId));
			}

			return $this->jsonResponse(true, array("projeto_id" => $projetoId), "Banco populado com sucesso.");
		} catch (Exception $e) {
			return $this->jsonResponse(false, null, $e->getMessage(), 500);
		}
	}


}