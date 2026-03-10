<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

class Web3WalletTransfer {
    private $supportedNetworks = [
        'ethereum' => [
            'chainId' => '0x1',
            'name' => 'Ethereum Mainnet',
            'rpcUrl' => 'https://mainnet.infura.io/v3/YOUR_INFURA_KEY'
        ],
        'bsc' => [
            'chainId' => '0x38',
            'name' => 'Binance Smart Chain',
            'rpcUrl' => 'https://bsc-dataseed.binance.org/'
        ],
        'polygon' => [
            'chainId' => '0x89',
            'name' => 'Polygon',
            'rpcUrl' => 'https://polygon-rpc.com/'
        ]
    ];

    public function handleRequest() {
        try {
            $method = $_SERVER['REQUEST_METHOD'];
            
            switch ($method) {
                case 'POST':
                    return $this->processTransaction();
                case 'GET':
                    return $this->getWalletInfo();
                default:
                    throw new Exception('Method not allowed');
            }
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage());
        }
    }

    private function processTransaction() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $required = ['walletAddress', 'recipientAddress', 'amount', 'network', 'transactionHash'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        // Validate wallet address format
        if (!$this->isValidAddress($input['walletAddress'])) {
            throw new Exception('Invalid wallet address format');
        }

        if (!$this->isValidAddress($input['recipientAddress'])) {
            throw new Exception('Invalid recipient address format');
        }

        // Validate network
        if (!isset($this->supportedNetworks[$input['network']])) {
            throw new Exception('Unsupported network');
        }

        // Validate amount
        if (!is_numeric($input['amount']) || $input['amount'] <= 0) {
            throw new Exception('Invalid amount');
        }

        // Log transaction attempt
        $this->logTransaction($input);

        // In a real application, you would:
        // 1. Verify the transaction on the blockchain
        // 2. Update your database
        // 3. Send confirmation emails
        // 4. Handle any business logic

        $response = [
            'success' => true,
            'message' => 'Transaction processed successfully',
            'transactionHash' => $input['transactionHash'],
            'network' => $input['network'],
            'amount' => $input['amount'],
            'timestamp' => date('Y-m-d H:i:s')
        ];

        return $this->successResponse($response);
    }

    private function getWalletInfo() {
        $walletAddress = $_GET['address'] ?? '';
        
        if (!$this->isValidAddress($walletAddress)) {
            throw new Exception('Invalid wallet address');
        }

        // In a real application, you would fetch actual wallet data
        $walletInfo = [
            'address' => $walletAddress,
            'networks' => $this->supportedNetworks,
            'supportedWallets' => [
                'metamask',
                'binance_wallet',
                'okx_wallet',
                'trust_wallet',
                'coinbase_wallet'
            ]
        ];

        return $this->successResponse($walletInfo);
    }

    private function isValidAddress($address) {
        // Basic Ethereum address validation
        return preg_match('/^0x[a-fA-F0-9]{40}$/', $address);
    }

    private function logTransaction($data) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'wallet' => $data['walletAddress'],
            'recipient' => $data['recipientAddress'],
            'amount' => $data['amount'],
            'network' => $data['network'],
            'tx_hash' => $data['transactionHash'],
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        // Log to file (in production, use proper logging)
        file_put_contents('transactions.log', json_encode($logEntry) . "\n", FILE_APPEND);
    }

    private function successResponse($data) {
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'data' => $data
        ]);
        exit();
    }

    private function errorResponse($message) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => $message
        ]);
        exit();
    }
}

// Initialize and handle request
$handler = new Web3WalletTransfer();
$handler->handleRequest();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web3 Wallet Transfer</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 90%;
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 2rem;
        }
        
        .wallet-section, .transfer-section {
            margin-bottom: 2rem;
        }
        
        .wallet-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .wallet-btn {
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            font-weight: 600;
        }
        
        .wallet-btn:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .wallet-btn.connected {
            border-color: #4CAF50;
            background: #f8fff8;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        input, select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .transfer-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .transfer-btn:hover {
            transform: translateY(-2px);
        }
        
        .transfer-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .status {
            margin-top: 1rem;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            display: none;
        }
        
        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .wallet-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Web3 Wallet Transfer</h1>
        
        <div class="wallet-section">
            <h3>Connect Your Wallet</h3>
            <div class="wallet-buttons">
                <button class="wallet-btn" onclick="connectWallet('metamask')">MetaMask</button>
                <button class="wallet-btn" onclick="connectWallet('binance')">Binance Wallet</button>
                <button class="wallet-btn" onclick="connectWallet('okx')">OKX Wallet</button>
                <button class="wallet-btn" onclick="connectWallet('trust')">Trust Wallet</button>
            </div>
            
            <div class="wallet-info" id="walletInfo">
                <strong>Connected:</strong> <span id="connectedAddress"></span><br>
                <strong>Network:</strong> <span id="connectedNetwork"></span>
            </div>
        </div>
        
        <div class="transfer-section">
            <h3>Send Funds</h3>
            <form id="transferForm">
                <div class="form-group">
                    <label for="network">Network</label>
                    <select id="network" required>
                        <option value="">Select Network</option>
                        <option value="ethereum">Ethereum</option>
                        <option value="bsc">Binance Smart Chain</option>
                        <option value="polygon">Polygon</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="recipient">Recipient Address</label>
                    <input type="text" id="recipient" placeholder="0x..." required>
                </div>
                
                <div class="form-group">
                    <label for="amount">Amount (ETH/BNB/MATIC)</label>
                    <input type="number" id="amount" step="0.0001" min="0" required>
                </div>
                
                <button type="submit" class="transfer-btn" id="transferBtn" disabled>
                    Send Transaction
                </button>
            </form>
            
            <div class="status" id="status"></div>
        </div>
    </div>

    <script>
        let currentWallet = null;
        let currentAccount = null;
        
        async function connectWallet(walletType) {
            try {
                let provider = null;
                
                switch(walletType) {
                    case 'metamask':
                        if (typeof window.ethereum !== 'undefined') {
                            provider = window.ethereum;
                        }
                        break;
                    case 'binance':
                        if (typeof window.BinanceChain !== 'undefined') {
                            provider = window.BinanceChain;
                        }
                        break;
                    case 'okx':
                        if (typeof window.okxwallet !== 'undefined') {
                            provider = window.okxwallet;
                        }
                        break;
                    case 'trust':
                        if (typeof window.ethereum !== 'undefined' && window.ethereum.isTrust) {
                            provider = window.ethereum;
                        }
                        break;
                }
                
                if (!provider) {
                    throw new Error(`${walletType} wallet not found. Please install it first.`);
                }
                
                // Request account access
                const accounts = await provider.request({
                    method: 'eth_requestAccounts'
                });
                
                if (accounts.length === 0) {
                    throw new Error('No accounts found');
                }
                
                currentAccount = accounts[0];
                currentWallet = walletType;
                
                // Get network info
                const chainId = await provider.request({
                    method: 'eth_chainId'
                });
                
                updateWalletUI(currentAccount, chainId);
                
                // Mark wallet as connected
                document.querySelectorAll('.wallet-btn').forEach(btn => {
                    btn.classList.remove('connected');
                });
                event.target.classList.add('connected');
                
                // Enable transfer button
                document.getElementById('transferBtn').disabled = false;
                
                showStatus('Wallet connected successfully!', 'success');
                
            } catch (error) {
                console.error('Error connecting wallet:', error);
                showStatus(error.message, 'error');
            }
        }
        
        function updateWalletUI(address, chainId) {
            document.getElementById('walletInfo').style.display = 'block';
            document.getElementById('connectedAddress').textContent = 
                address.substring(0, 6) + '...' + address.substring(38);
            
            let networkName = 'Unknown';
            switch(chainId) {
                case '0x1': networkName = 'Ethereum'; break;
                case '0x38': networkName = 'BSC'; break;
                case '0x89': networkName = 'Polygon'; break;
            }
            document.getElementById('connectedNetwork').textContent = networkName;
        }
        
        async function sendTransaction() {
            if (!currentAccount) {
                showStatus('Please connect your wallet first', 'error');
                return;
            }
            
            const network = document.getElementById('network').value;
            const recipient = document.getElementById('recipient').value;
            const amount = document.getElementById('amount').value;
            
            if (!network || !recipient || !amount) {
                showStatus('Please fill in all fields', 'error');
                return;
            }
            
            try {
                // Convert amount to Wei
                const amountWei = '0x' + (parseFloat(amount) * Math.pow(10, 18)).toString(16);
                
                // Send transaction
                const txHash = await window.ethereum.request({
                    method: 'eth_sendTransaction',
                    params: [{
                        from: currentAccount,
                        to: recipient,
                        value: amountWei,
                        gas: '0x5208', // 21000 gas for basic transfer
                    }],
                });
                
                // Send transaction data to PHP backend
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        walletAddress: currentAccount,
                        recipientAddress: recipient,
                        amount: amount,
                        network: network,
                        transactionHash: txHash,
                        walletType: currentWallet
                    })
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    showStatus(`Transaction sent! Hash: ${txHash.substring(0, 10)}...`, 'success');
                    document.getElementById('transferForm').reset();
                } else {
                    showStatus(result.message, 'error');
                }
                
            } catch (error) {
                console.error('Transaction error:', error);
                showStatus(error.message || 'Transaction failed', 'error');
            }
        }
        
        function showStatus(message, type) {
            const status = document.getElementById('status');
            status.textContent = message;
            status.className = `status ${type}`;
            status.style.display = 'block';
            
            setTimeout(() => {
                status.style.display = 'none';
            }, 5000);
        }
        
        // Form submission
        document.getElementById('transferForm').addEventListener('submit', function(e) {
            e.preventDefault();
            sendTransaction();
        });
        
        // Network change detection
        if (typeof window.ethereum !== 'undefined') {
            window.ethereum.on('chainChanged', (chainId) => {
                if (currentAccount) {
                    updateWalletUI(currentAccount, chainId);
                }
            });
            
            window.ethereum.on('accountsChanged', (accounts) => {
                if (accounts.length === 0) {
                    currentAccount = null;
                    currentWallet = null;
                    document.getElementById('walletInfo').style.display = 'none';
                    document.getElementById('transferBtn').disabled = true;
                    document.querySelectorAll('.wallet-btn').forEach(btn => {
                        btn.classList.remove('connected');
                    });
                } else {
                    currentAccount = accounts[0];
                    window.ethereum.request({method: 'eth_chainId'})
                        .then(chainId => updateWalletUI(currentAccount, chainId));
                }
            });
        }
    </script>
</body>
</html>