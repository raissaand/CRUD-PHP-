<?php
namespace Entity;

/**
* Projeto
*
* @Entity
* @Table(name="projeto")
* @author Marcos Iran<marcosiran@gmail.com>
*/

class Projeto{


	/**
	* @Id
	* @Column(type="integer", nullable=false)
	* @GeneratedValue(strategy="IDENTITY")
	*/
	public $id;

	/**
	* @Column(name="descricao", type="string", length=255, nullable=false)
	*/
	public $descricao;

	/**
	* @Column(name="nome", type="string", length=255, nullable=true)
	*/
	public $nome;


	public function getId(){
			return $this->id;
	}

	public function getDescricao(){				
			return $this->descricao;
	}

	public function setDescricao($descricao){				
			$this->descricao = $descricao;
			return $this->descricao;
	}	

	public function getNome(){
			return $this->nome;
	}

	public function setNome($nome){
			$this->nome = $nome;
			return $this->nome;
	}
}