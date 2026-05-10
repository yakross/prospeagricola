<?php
class Email {
    
    public static function enviarRecuperacion($email, $nombre, $token) {
        $asunto = "Recuperación de Contraseña - ProspecAgrícola";
        $enlace = BASE_URL . "reset_password.php?token=" . $token;
        
        $mensaje = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #28a745; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                .button { background: #28a745; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🌾 ProspecAgrícola</h1>
                </div>
                <div class='content'>
                    <h2>Hola, {$nombre}</h2>
                    <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>
                    
                    <div style='text-align: center;'>
                        <a href='{$enlace}' class='button'>Restablecer Contraseña</a>
                    </div>
                    
                    <p><strong>Este enlace expira en 1 hora.</strong></p>
                    
                    <p style='font-size: 12px; color: #666;'>
                        Si el botón no funciona, copia este enlace:<br>
                        {$enlace}
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Usar función mail() nativa de PHP
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">" . "\r\n";
        
        return mail($email, $asunto, $mensaje, $headers);
    }
}
?>
