<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') exit;

$host = "mysql.newtransp.kinghost.net"; 
$user = "newtransp";
$pass = "New3060";
$db   = "newtransp";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(["erro" => "Falha na conexão: " . $conn->connect_error]));
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("UPDATE monitor_expedicao SET ativo = 0 WHERE id = ?");
    $stmt->bind_param("s", $id);
    if ($stmt->execute()) echo json_encode(["status" => "sucesso"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $conn->query("SELECT * FROM monitor_expedicao WHERE ativo = 1 ORDER BY id DESC");
    $lista = [];
    while($row = $result->fetch_assoc()) {
        $lista[] = [
            'id' => $row['id'], 
            'nota' => $row['nota'],
            'cliente' => $row['cliente'],
            'caixas' => $row['caixas'],
            'cidade' => $row['cidade'],
            'coleta' => $row['coleta'],
            'previsao' => $row['previsao'],
            'transp' => $row['transportadora'],
            'status' => $row['status'],
            'observacao' => $row['observacao'],
            'dataEntrega' => $row['data_entrega'],
            'bloqueado' => (int)$row['bloqueado']
        ];
    }
    echo json_encode($lista);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);

if ($dados) {
    $bloquear = ($dados['salvo'] == true && $dados['status'] !== 'AGUARDANDO') ? 1 : 0;

    $sql = "INSERT INTO monitor_expedicao (id, nota, cliente, caixas, cidade, coleta, previsao, transportadora, status, observacao, data_entrega, ativo, bloqueado) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?) 
            ON DUPLICATE KEY UPDATE 
            nota=VALUES(nota), cliente=VALUES(cliente), caixas=VALUES(caixas), cidade=VALUES(cidade), 
            coleta=VALUES(coleta), previsao=VALUES(previsao), transportadora=VALUES(transportadora), 
            status=VALUES(status), observacao=VALUES(observacao), data_entrega=VALUES(data_entrega), ativo=1, bloqueado=VALUES(bloqueado)";

    $stmt = $conn->prepare($sql);
    
    $nota_val    = strtoupper($dados['nota'] ?? "");
    $cliente_val = strtoupper($dados['cliente'] ?? "");
    $caixas_val  = (int)($dados['caixas'] ?? 0);
    $cidade_val  = strtoupper($dados['cidade'] ?? "");
    $transp_val  = strtoupper($dados['transp'] ?? "");
    $status_val  = strtoupper($dados['status'] ?? "AGUARDANDO");
    $obs_val     = strtoupper($dados['observacao'] ?? "");
    
    $coleta   = !empty($dados['coleta']) ? $dados['coleta'] : null;
    $previsao = !empty($dados['previsao']) ? $dados['previsao'] : null;
    $entrega  = !empty($dados['dataEntrega']) ? $dados['dataEntrega'] : null;

    $stmt->bind_param("sssisssssssi", 
        $dados['id'], $nota_val, $cliente_val, $caixas_val, $cidade_val, 
        $coleta, $previsao, $transp_val, $status_val, $obs_val, $entrega, $bloquear
    );

    if ($stmt->execute()) echo json_encode(["status" => "sucesso"]);
    else echo json_encode(["erro" => $stmt->error]);
}
?>