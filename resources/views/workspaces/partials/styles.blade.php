<link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet"/>
<!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/jerosado/Drawflow/dist/drawflow.min.css"> -->
<script src="https://cdn.jsdelivr.net/npm/drawflow@0.0.59/dist/drawflow.min.js"></script>
<style>
    /* Toastr Customization */
    #toast-container > div {
        opacity: 1 !important;
        border-radius: 10px !important; /* Pill shape */
        box-shadow: 0 10px 30px rgba(0,0,0,0.3) !important;
        backdrop-filter: blur(16px) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        padding: 12px 24px 12px 50px !important; /* Added left padding for icon */
        font-family: 'Inter', sans-serif !important;
        width: auto !important;
        min-width: 300px !important;
        max-width: 450px !important;
        background-position: 15px center !important;
        background-repeat: no-repeat !important; /* Ensure icon doesn't repeat */
    }

    /* Success - Green */
    .toast-success {
        background-color: rgba(16, 185, 129, 0.15) !important; 
        color: #fff !important;
        border-color: rgba(16, 185, 129, 0.3) !important;
    }

    /* Error - Red */
    .toast-error {
        background-color: rgba(239, 68, 68, 0.15) !important; 
        color: #fff !important;
        border-color: rgba(239, 68, 68, 0.3) !important;
    }
    
    /* Info - Blue */
    .toast-info {
        background-color: rgba(59, 130, 246, 0.15) !important; 
            color: #fff !important;
            border-color: rgba(59, 130, 246, 0.3) !important;
    }

    /* Warning - Amber */
    .toast-warning {
            background-color: rgba(245, 158, 11, 0.15) !important; 
            color: #fff !important;
            border-color: rgba(245, 158, 11, 0.3) !important;
    }

    .toast-title {
        font-weight: 600 !important;
        font-size: 1.05rem !important;
        margin-bottom: 2px !important;
    }

    .toast-message {
        font-size: 0.95rem !important;
        opacity: 0.9;
    }
    
    .toast-close-button {
        top: -2px !important; 
        right: 0px !important;
        color: #fff !important; 
        text-shadow: none !important;
        opacity: 0.6 !important;
        font-weight: 300 !important;
    }
    
    .toast-close-button:hover {
        opacity: 1 !important;
    }
</style>
