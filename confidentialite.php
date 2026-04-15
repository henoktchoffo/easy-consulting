<?php
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Easy Consulting - Confidentialité</title>
    <!-- Google Fonts pour un rendu professionnel -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 (gratuit) pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(1405deg, #dbcfcf 0%, #d9e0e8 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 0rem;
        }

        /* Conteneur principal style carte */
        .confidentiality-container {
            max-width: 1280px;
            width: 100%;
            background: #190920;
            /* border-radius: 0.5rem; */
            box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.145), 0 4px 12px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        /* Bandeau haut avec dégradé signature */
           /* MODIFIED: hero with image + overlay */
        .hero-bar {
            position: relative;
            padding: 1.8rem 2.5rem;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            overflow: hidden;
            height: 280px;
        }

        .hero-bar::before {
            content: "";
            position: absolute;
            inset: 0;
            background: url("https://images.unsplash.com/photo-1554224155-6726b3ff858f") center/cover no-repeat;
            z-index: 0;
        }

        .hero-bar::after {
            content: "";
            position: absolute;
            inset: 0;
            background:rgba(146, 148, 150, 0.7);
            z-index: 1;
        }

        .hero-bar > * {
            position: relative;
            z-index: 2;
        }
        .brand h2 {
            font-size: 1.2rem;
            font-weight: 6500;
            letter-spacing: -0.5px;
        }

        .brand p {
            font-size: 0.85rem;
            opacity: 0.85;
            font-weight: 400;
            margin-top: 0.2rem;
        }

        .badge-legal {
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(4px);
            padding: 0.5rem 1rem;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 500;
            border: 1px solid rgba(255,255,255,0.2);
          
        }

        .badge-legal i {
            margin-right: 6px;
            font-size: 0.9rem;
        }

        /* Grille principale */
        .content-grid {
            display: flex;
            flex-wrap: wrap;
        }

        .main-policy {
            flex: 2;
            padding: 2.5rem;
            background: #fff;
        }

        .sidebar-info {
            flex: 1;
            background: #f8fafd;
            padding: 2rem 1.8rem;
            border-left: 1px solid #e6edf4;
        }

        /* Titres et styles */
        h1 {
            font-size: 1.9rem;
            font-weight: 700;
            color: #0b2b3b;
            margin-bottom: 0.5rem;
        }

        .last-update {
            font-size: 0.8rem;
            color: #6c7a8a;
            border-left: 3px solid #2c7da0;
            padding-left: 12px;
            margin: 1rem 0 1.8rem 0;
        }

        .policy-section {
            margin-bottom: 1.8rem;
            border-bottom: 1px solid #eef2f8;
            padding-bottom: 1.2rem;
        }

        .policy-section:last-child {
            border-bottom: none;
        }

        .policy-section h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1e4a6e;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .policy-section h3 i {
            color: #2c7da0;
            font-size: 1.2rem;
            width: 28px;
        }

        .policy-section p, .policy-section li {
            font-size: 0.95rem;
            line-height: 1.5;
            color: #2d3e50;
        }

        .policy-section ul {
            padding-left: 1.8rem;
            margin-top: 0.5rem;
        }

        .policy-section li {
            margin-bottom: 0.4rem;
        }

        /* Alert légal (CGI) */
        .legal-alert {
            background: #fff7e5;
            border-left: 5px solid #e6a017;
            padding: 1rem 1.2rem;
            border-radius: 14px;
            margin: 1.5rem 0 1rem 0;
        }

        .legal-alert strong {
            color: #b45f06;
            display: block;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .legal-alert p {
            font-size: 0.85rem;
            color: #5e4a1a;
            margin-top: 6px;
        }

        /* Sidebar */
        .info-card {
            background: white;
            border-radius: 20px;
            padding: 1.2rem 1.4rem;
            margin-bottom: 1.8rem;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.02);
            border: 1px solid #e9edf2;
        }

        .info-card h4 {
            font-size: 1rem;
            font-weight: 700;
            color: #0b2b3b;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 2px solid #e0e8f0;
            padding-bottom: 8px;
        }

        .contact-detail {
            font-size: 0.85rem;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #2c3e4e;
        }

        .contact-detail i {
            width: 24px;
            color: #1e6f5c;
            font-size: 1rem;
        }

        .rccm {
            background: #ecf7f2;
            border-radius: 14px;
            padding: 0.9rem;
            text-align: center;
            font-size: 0.8rem;
            font-weight: 500;
            font-family: monospace;
            letter-spacing: 0.3px;
            margin-top: 1rem;
        }

        .btn-pulse {
            display: inline-block;
            background: #0b2b3b;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 500;
            text-decoration: none;
            margin-top: 0.8rem;
            transition: 0.2s;
        }

        .btn-pulse:hover {
            background: #1a4b6e;
        }

        footer {
            background: #000000;
            text-align: center;
            padding: 1.2rem;
            font-size: 0.7rem;
            color: #fdfeff;
            border-top: 1px solid #e2e8f0;
        }

        @media (max-width: 990px) {
            body { padding: 0.01rem; }
            .main-policy, .sidebar-info { padding: 1.5rem; }
            h1 { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
    
<div class="confidentiality-container">

</header>
    <div class="hero-bar">
        <div class="brand">
            <h2>EASY CONSULTING</h2> <br>
             <p>La qualité du conseil qui fait la différence</p><br>
        <div class="badge-legal">
            <i class="fas fa-shield-alt"></i> Protection des données & conformité fiscale
        </div>
            </div>
       <a href="home.html"><p style="color: #a7d4e1;">Accueil > Confidentiel</p></a> 
    </div>

    <div class="content-grid">
        <!-- Section principale : politique de confidentialité -->
        <div class="main-policy">
            <h1>Politique de Confidentialité</h1>
            <div class="last-update">
                <i class="far fa-calendar-alt"></i> Dernière mise à jour : Avril 2026 · Conforme au CGI (Cameroun)
            </div>

            <div class="policy-section">
                <h3><i class="fas fa-database"></i> Collecte des informations</h3>
                <p>Dans le cadre de nos prestations (création d’entreprise, déclarations fiscales, assistance comptable, formations), Easy Consulting collecte les données strictement nécessaires : identité, NIU, documents fiscaux, coordonnées professionnelles. Ces informations sont traitées uniquement pour l’exécution de nos missions et le respect de nos obligations légales.</p>
            </div>

            <div class="policy-section">
                <h3><i class="fas fa-lock"></i> Utilisation et protection des données</h3>
                <p>Vos données ne sont jamais cédées à des tiers à des fins commerciales. Nous mettons en œuvre des mesures techniques et organisationnelles (accès restreint, chiffrement, audits internes) pour garantir leur intégrité et confidentialité. Conformément à l’article L104 du CGI, nous assurons la traçabilité des documents fiscaux et attestations de conformité.</p>
            </div>

            <div class="policy-section">
                <h3><i class="fas fa-gavel"></i> Base légale et conformité fiscale</h3>
                <p>Easy Consulting respecte scrupuleusement la législation fiscale camerounaise. À partir de l’année <strong>2026</strong>, toute entreprise doit être en règle avec l’administration fiscale. Nous accompagnons nos clients dans l’obtention de l’<strong>Attestation de Conformité Fiscale (ACF)</strong> et la production des déclarations (DSF, impôts, taxes). Le non-respect expose à une amende de <strong>25 000 FCFA</strong> (article L104 du CGI).</p>
                <div class="legal-alert">
                    <strong><i class="fas fa-exclamation-triangle"></i> AVERTISSEMENT OFFICIEL</strong>
                    <p>Selon l’article L104 du Code Général des Impôts (CGI), tout défaut de présentation de l’ACF à compter de 2026 entraîne une amende de 25 000 FCFA. Easy Consulting vous assure un suivi rigoureux pour éviter toute pénalité.</p>
                </div>
            </div>

            <div class="policy-section">
                <h3><i class="fas fa-user-check"></i> Vos droits</h3>
                <p>Conformément aux dispositions en vigueur au Cameroun, vous disposez d’un droit d’accès, de rectification et d’opposition sur vos données personnelles. Pour exercer ces droits, contactez notre Délégué à la Protection des Données via l’adresse officielle du cabinet.</p>
            </div>

            <div class="policy-section">
                <h3><i class="fas fa-clock"></i> Durée de conservation</h3>
                <p>Les données comptables et fiscales sont conservées pendant la durée légale de prescription (10 ans pour les documents fiscaux). Les informations de contact sont archivées 3 ans après la fin de la relation commerciale, sauf obligation légale contraire.</p>
            </div>
        </div>

        <!-- Sidebar informations légales & contact -->
        <div class="sidebar-info">
            <div class="info-card">
                <h4><i class="fas fa-building"></i> Identité & agréments</h4>
                <div class="contact-detail"><i class="fas fa-registered"></i> <span><strong>RCCM :</strong> CM/DLA/02/2025/A10/01427</span></div>
                <div class="contact-detail"><i class="fas fa-map-marker-alt"></i> <span>Douala - Nouvelle Route Cité SIC (derrière la Saladère)</span></div>
                <div class="contact-detail"><i class="fas fa-envelope"></i> <span>easyconsulting78@gmail.com</span></div>
                <div class="contact-detail"><i class="fas fa-phone-alt"></i> <span>+237 683 35 44 95 / 655 00 83 56</span></div>
                <div class="rccm">
                    <i class="fas fa-check-circle" style="color:#1e6f5c"></i> N° Contributeur & conformité fiscale active
                </div>
            </div>

            <div class="info-card">
                <h4><i class="fas fa-handshake"></i> Engagement de confidentialité</h4>
                <p style="font-size:0.85rem; line-height:1.4">Tous nos collaborateurs (répétiteurs, fiscalistes, experts-comptables) signent une clause de confidentialité professionnelle. Vos déclarations DSF, fichiers de paie et documents stratégiques sont traités dans un environnement sécurisé.</p>
                <a href="#" class="btn-pulse"><i class="fas fa-file-contract"></i> Demander notre politique détaillée</a>
            </div>

            <div class="info-card">
                <h4><i class="fas fa-chalkboard-user"></i> Conformité formation</h4>
                <p style="font-size:0.8rem">Nos formations en fiscalité et comptabilité incluent un module sur la protection des données clients et la confidentialité fiscale. Attestation de fin de formation remise.</p>
                <div style="margin-top:12px; font-size:0.75rem; background:#eef2fa; padding:8px; border-radius:12px;">
                    <i class="fas fa-certificate"></i> <strong>N° RCCM enregistré :</strong> CM/DLA/02/2025/A10/01427
                </div>
            </div>
        </div>
    </div>
    <footer>
        <i class="far fa-copyright"></i> 2026 EASY CONSULTING – Cabinet d'expertise comptable et fiscale – Conformité article L104 CGI | La qualité du service qui fait la différence
    </footer>
</div>
</body>
</html>
?>