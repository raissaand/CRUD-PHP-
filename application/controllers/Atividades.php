<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Atividades extends CI_Controller{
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

	private function readJsonBody(){
		$data = json_decode(file_get_contents("php://input"), true);
		return is_array($data) ? $data : array();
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

	private function fkColumn(PDO $pdo){
		return $this->hasColumn($pdo, 'atividade', 'projeto_id') ? 'projeto_id' : 'idProjeto';
	}

	// GET /atividades  | POST /atividades
	public function index(){
		$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

		if ($method === 'GET') {
			try {
				$pdo = $this->pdo();
				$fk = $this->fkColumn($pdo);
				$hasNomeAtiv = $this->hasColumn($pdo, 'atividade', 'nome');
				$hasNomeProj = $this->hasColumn($pdo, 'projeto', 'nome');

				$sql = "SELECT a.id,
							" . ($hasNomeAtiv ? "a.nome AS nome," : "NULL AS nome,") . "
							a.descricao AS descricao,
							a.$fk AS projeto_id,
							" . ($hasNomeProj ? "p.nome" : "p.descricao") . " AS projeto_nome
						FROM atividade a
						LEFT JOIN projeto p ON p.id = a.$fk
						ORDER BY a.id ASC";
				$stmt = $pdo->query($sql);
				$data = $stmt->fetchAll();
				return $this->jsonResponse(true, $data);
			} catch (Exception $e) {
				return $this->jsonResponse(false, null, $e->getMessage(), 500);
			}
		}

		if ($method === 'POST') {
			$body = $this->readJsonBody();
			$nome = isset($body['nome']) ? trim($body['nome']) : null;
			$descricao = isset($body['descricao']) ? trim($body['descricao']) : null;
			$projetoId = isset($body['projeto_id']) ? (int)$body['projeto_id'] : null;

			if (!$descricao) {
				return $this->jsonResponse(false, null, "Campo 'descricao' é obrigatório.", 400);
			}
			if (!$projetoId) {
				return $this->jsonResponse(false, null, "Campo 'projeto_id' é obrigatório.", 400);
			}

			try {
				$pdo = $this->pdo();
				$fk = $this->fkColumn($pdo);
				$hasNomeAtiv = $this->hasColumn($pdo, 'atividade', 'nome');

				// valida projeto existe
				$stp = $pdo->prepare("SELECT id FROM projeto WHERE id = ?");
				$stp->execute(array($projetoId));
				if (!$stp->fetch()) {
					return $this->jsonResponse(false, null, "Projeto não encontrado.", 404);
				}

				if ($hasNomeAtiv) {
					$stmt = $pdo->prepare("INSERT INTO atividade (nome, descricao, $fk, dataCadastro) VALUES (?, ?, ?, NOW())");
					$stmt->execute(array($nome ?: null, $descricao, $projetoId));
				} else {
					$stmt = $pdo->prepare("INSERT INTO atividade (descricao, $fk, dataCadastro) VALUES (?, ?, NOW())");
					$stmt->execute(array($descricao, $projetoId));
				}

				$id = (int)$pdo->lastInsertId();
				return $this->jsonResponse(true, array("id" => $id), "Atividade criada com sucesso.", 201);
			} catch (Exception $e) {
				return $this->jsonResponse(false, null, $e->getMessage(), 500);
			}
		}

		return $this->jsonResponse(false, null, "Método não suportado.", 405);
	}

	// GET /atividades/{id} | PUT /atividades/{id} | DELETE /atividades/{id}
	public function item($id){
		$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
		$id = (int)$id;

		$pdo = null;
		$fk = null;
		$hasNomeAtiv = false;
		$hasNomeProj = false;
		try {
			$pdo = $this->pdo();
			$fk = $this->fkColumn($pdo);
			$hasNomeAtiv = $this->hasColumn($pdo, 'atividade', 'nome');
			$hasNomeProj = $this->hasColumn($pdo, 'projeto', 'nome');
		} catch (Exception $e) {
			return $this->jsonResponse(false, null, $e->getMessage(), 500);
		}

		if ($method === 'GET') {
			$sql = "SELECT a.id,
						" . ($hasNomeAtiv ? "a.nome AS nome," : "NULL AS nome,") . "
						a.descricao AS descricao,
						a.$fk AS projeto_id,
						" . ($hasNomeProj ? "p.nome" : "p.descricao") . " AS projeto_nome
					FROM atividade a
					LEFT JOIN projeto p ON p.id = a.$fk
					WHERE a.id = ?
					LIMIT 1";
			$stmt = $pdo->prepare($sql);
			$stmt->execute(array($id));
			$row = $stmt->fetch();
			if (!$row) return $this->jsonResponse(false, null, "Atividade não encontrada.", 404);
			return $this->jsonResponse(true, $row);
		}

		if ($method === 'PUT') {
			$body = $this->readJsonBody();
			// valida existe
			$chk = $pdo->prepare("SELECT id FROM atividade WHERE id = ?");
			$chk->execute(array($id));
			if (!$chk->fetch()) return $this->jsonResponse(false, null, "Atividade não encontrada.", 404);

			$fields = array();
			$params = array();

			if (array_key_exists('nome', $body)) {
				if ($hasNomeAtiv) {
					$nome = $body['nome'];
					$fields[] = "nome = ?";
					$params[] = ($nome !== null ? trim($nome) : null);
				}
			}

			if (array_key_exists('descricao', $body)) {
				$descricao = $body['descricao'];
				if ($descricao === null || trim($descricao) === '') {
					return $this->jsonResponse(false, null, "Campo 'descricao' não pode ser vazio.", 400);
				}
				$fields[] = "descricao = ?";
				$params[] = trim($descricao);
			}

			if (array_key_exists('projeto_id', $body)) {
				$projetoId = (int)$body['projeto_id'];
				if (!$projetoId) {
					return $this->jsonResponse(false, null, "Campo 'projeto_id' inválido.", 400);
				}
				$stp = $pdo->prepare("SELECT id FROM projeto WHERE id = ?");
				$stp->execute(array($projetoId));
				if (!$stp->fetch()) return $this->jsonResponse(false, null, "Projeto não encontrado.", 404);

				$fields[] = "$fk = ?";
				$params[] = $projetoId;
			}

			if (!$fields) {
				return $this->jsonResponse(true, null, "Nada para atualizar.");
			}
			$params[] = $id;
			$sql = "UPDATE atividade SET " . implode(", ", $fields) . " WHERE id = ?";
			$stmt = $pdo->prepare($sql);
			$stmt->execute($params);
			return $this->jsonResponse(true, array("id"=>$id), "Atividade atualizada com sucesso.");
		}

		if ($method === 'DELETE') {
			$stmt = $pdo->prepare("DELETE FROM atividade WHERE id = ?");
			$stmt->execute(array($id));
			return $this->jsonResponse(true, null, "Atividade excluída com sucesso.");
		}

		return $this->jsonResponse(false, null, "Método não suportado.", 405);
	}

	// GET /atividades/buscar?id=
	public function buscar(){
		$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
		if (!$id) {
			return $this->jsonResponse(false, null, "Query param 'id' é obrigatório.", 400);
		}
		return $this->item($id);
	}
}

