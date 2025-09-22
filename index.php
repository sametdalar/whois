<?php
require_once 'WhoisLookup.php';

$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['domain'])) {
    $whois = new WhoisLookup();
    $domain = trim($_POST['domain']);
    
    if (!empty($domain)) {
        $result = $whois->lookup($domain);
        if (isset($result['error'])) {
            $error = $result['error'];
            $result = null;
        }
    } else {
        $error = 'Lütfen bir domain adı girin';
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Domain Whois Sorgu Aracı</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-search"></i> Domain Whois Sorgu Aracı</h1>
            <p>Herhangi bir domain hakkında detaylı bilgi alın</p>
        </header>

        <div class="search-section">
            <form method="POST" id="whoisForm">
                <div class="input-group">
                    <input type="text" 
                           name="domain" 
                           id="domainInput" 
                           placeholder="Domain adını girin (örn: google.com)" 
                           value="<?php echo isset($_POST['domain']) ? htmlspecialchars($_POST['domain']) : ''; ?>"
                           required>
                    <button type="submit" id="searchBtn">
                        <i class="fas fa-search"></i> Sorgula
                    </button>
                </div>
            </form>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($result): ?>
            <div class="result-section">
                <h2><i class="fas fa-info-circle"></i> Whois Bilgileri</h2>
                
                <div class="result-grid">
                    <div class="result-card">
                        <h3><i class="fas fa-globe"></i> Domain Bilgileri</h3>
                        <div class="info-item">
                            <span class="label">Domain:</span>
                            <span class="value"><?php echo htmlspecialchars($result['domain']); ?></span>
                        </div>
                        <?php if (!empty($result['registrar'])): ?>
                        <div class="info-item">
                            <span class="label">Registrar:</span>
                            <span class="value"><?php echo htmlspecialchars($result['registrar']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="result-card">
                        <h3><i class="fas fa-calendar"></i> Tarih Bilgileri</h3>
                        <?php if (!empty($result['creation_date'])): ?>
                        <div class="info-item">
                            <span class="label">Oluşturulma:</span>
                            <span class="value"><?php echo htmlspecialchars($result['creation_date']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($result['expiry_date'])): ?>
                        <div class="info-item">
                            <span class="label">Son Geçerlilik:</span>
                            <span class="value"><?php echo htmlspecialchars($result['expiry_date']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($result['updated_date'])): ?>
                        <div class="info-item">
                            <span class="label">Son Güncelleme:</span>
                            <span class="value"><?php echo htmlspecialchars($result['updated_date']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($result['name_servers'])): ?>
                    <div class="result-card">
                        <h3><i class="fas fa-server"></i> Name Server'lar</h3>
                        <div class="name-servers">
                            <?php foreach ($result['name_servers'] as $ns): ?>
                                <div class="ns-item"><?php echo htmlspecialchars($ns); ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($result['status'])): ?>
                    <div class="result-card">
                        <h3><i class="fas fa-shield-alt"></i> Durum</h3>
                        <div class="status-list">
                            <?php foreach ($result['status'] as $status): ?>
                                <span class="status-badge"><?php echo htmlspecialchars($status); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="raw-data-section">
                    <h3><i class="fas fa-code"></i> Ham Veri</h3>
                    <button type="button" id="toggleRawData" class="toggle-btn">
                        <i class="fas fa-eye"></i> Ham Veriyi Göster/Gizle
                    </button>
                    <div id="rawData" class="raw-data" style="display: none;">
                        <pre><?php echo htmlspecialchars($result['raw_data']); ?></pre>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="supported-tlds">
            <h3><i class="fas fa-list"></i> Desteklenen Uzantılar</h3>
            <div class="tld-list">
                <?php
                $whois = new WhoisLookup();
                $tlds = $whois->getSupportedTlds();
                foreach ($tlds as $tld): ?>
                    <span class="tld-badge">.<?php echo $tld; ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        // AJAX ile whois sorgusu
        async function performWhoisLookup(domain) {
            const btn = document.getElementById('searchBtn');
            const originalBtnText = btn.innerHTML;
            
            // Loading state
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sorgulanıyor...';
            btn.disabled = true;
            
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ domain: domain })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    displayResults(data.data);
                } else {
                    showError(data.error);
                }
            } catch (error) {
                showError('Bağlantı hatası: ' + error.message);
            } finally {
                // Reset button
                btn.innerHTML = originalBtnText;
                btn.disabled = false;
            }
        }

        // Sonuçları göster
        function displayResults(result) {
            // Mevcut sonuçları temizle
            const existingResult = document.querySelector('.result-section');
            const existingError = document.querySelector('.error-message');
            
            if (existingResult) existingResult.remove();
            if (existingError) existingError.remove();
            
            // Yeni sonuçları oluştur
            const resultSection = createResultSection(result);
            document.querySelector('.search-section').insertAdjacentElement('afterend', resultSection);
            
            // Sayfayı sonuçlara kaydır
            resultSection.scrollIntoView({ behavior: 'smooth' });
        }

        // Hata mesajını göster
        function showError(message) {
            // Mevcut hata mesajını temizle
            const existingError = document.querySelector('.error-message');
            if (existingError) existingError.remove();
            
            // Yeni hata mesajını oluştur
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
            
            document.querySelector('.search-section').insertAdjacentElement('afterend', errorDiv);
        }

        // Sonuç bölümünü oluştur
        function createResultSection(result) {
            const section = document.createElement('div');
            section.className = 'result-section';
            
            let nameServersHtml = '';
            if (result.name_servers && result.name_servers.length > 0) {
                nameServersHtml = `
                    <div class="result-card">
                        <h3><i class="fas fa-server"></i> Name Server'lar</h3>
                        <div class="name-servers">
                            ${result.name_servers.map(ns => `<div class="ns-item">${ns}</div>`).join('')}
                        </div>
                    </div>
                `;
            }
            
            let statusHtml = '';
            if (result.status && result.status.length > 0) {
                statusHtml = `
                    <div class="result-card">
                        <h3><i class="fas fa-shield-alt"></i> Durum</h3>
                        <div class="status-list">
                            ${result.status.map(status => `<span class="status-badge">${status}</span>`).join('')}
                        </div>
                    </div>
                `;
            }
            
            section.innerHTML = `
                <h2><i class="fas fa-info-circle"></i> Whois Bilgileri</h2>
                
                <div class="result-grid">
                    <div class="result-card">
                        <h3><i class="fas fa-globe"></i> Domain Bilgileri</h3>
                        <div class="info-item">
                            <span class="label">Domain:</span>
                            <span class="value">${result.domain || 'Bilinmiyor'}</span>
                        </div>
                        ${result.registrar ? `
                        <div class="info-item">
                            <span class="label">Registrar:</span>
                            <span class="value">${result.registrar}</span>
                        </div>
                        ` : ''}
                    </div>

                    <div class="result-card">
                        <h3><i class="fas fa-calendar"></i> Tarih Bilgileri</h3>
                        ${result.creation_date ? `
                        <div class="info-item">
                            <span class="label">Oluşturulma:</span>
                            <span class="value">${result.creation_date}</span>
                        </div>
                        ` : ''}
                        ${result.expiry_date ? `
                        <div class="info-item">
                            <span class="label">Son Geçerlilik:</span>
                            <span class="value">${result.expiry_date}</span>
                        </div>
                        ` : ''}
                        ${result.updated_date ? `
                        <div class="info-item">
                            <span class="label">Son Güncelleme:</span>
                            <span class="value">${result.updated_date}</span>
                        </div>
                        ` : ''}
                    </div>

                    ${nameServersHtml}
                    ${statusHtml}
                </div>

                <div class="raw-data-section">
                    <h3><i class="fas fa-code"></i> Ham Veri</h3>
                    <button type="button" class="toggle-btn" onclick="toggleRawData()">
                        <i class="fas fa-eye"></i> Ham Veriyi Göster/Gizle
                    </button>
                    <div id="rawData" class="raw-data" style="display: none;">
                        <pre>${result.raw_data || 'Ham veri bulunamadı'}</pre>
                    </div>
                </div>
            `;
            
            return section;
        }

        // Ham veri toggle fonksiyonu
        function toggleRawData() {
            const rawData = document.getElementById('rawData');
            const btn = document.querySelector('.toggle-btn');
            const icon = btn.querySelector('i');
            
            if (rawData.style.display === 'none') {
                rawData.style.display = 'block';
                icon.className = 'fas fa-eye-slash';
                btn.innerHTML = '<i class="fas fa-eye-slash"></i> Ham Veriyi Göster/Gizle';
            } else {
                rawData.style.display = 'none';
                icon.className = 'fas fa-eye';
                btn.innerHTML = '<i class="fas fa-eye"></i> Ham Veriyi Göster/Gizle';
            }
        }

        // Form submit handler
        document.getElementById('whoisForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const domain = document.getElementById('domainInput').value.trim();
            
            if (domain) {
                performWhoisLookup(domain);
            } else {
                showError('Lütfen bir domain adı girin');
            }
        });

        // Enter tuşu ile form gönderimi
        document.getElementById('domainInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const domain = this.value.trim();
                
                if (domain) {
                    performWhoisLookup(domain);
                } else {
                    showError('Lütfen bir domain adı girin');
                }
            }
        });

        // Sayfa yüklendiğinde focus
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('domainInput')?.focus();
        });
    </script>
</body>
</html>
