<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Código de Recuperación - TAMATS</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f5f5;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff;">
        <!-- Header con gradiente -->
        <tr>
            <td style="background: linear-gradient(135deg, #a729d4 0%, #ff1c90 100%); padding: 50px 30px; text-align: center;">
                <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center;">
                    <span style="font-size: 40px;">🔐</span>
                </div>
                <h1 style="color: #ffffff; margin: 0; font-size: 36px; letter-spacing: 4px; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">TAMATS</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0; font-size: 16px; font-weight: 300;">Recuperación de Contraseña</p>
            </td>
        </tr>
        
        <!-- Content -->
        <tr>
            <td style="padding: 50px 40px;">
                <h2 style="color: #1a0a2e; margin: 0 0 20px 0; font-size: 26px; text-align: center;">
                    Hola, {{ $nombre }} 👋
                </h2>
                
                <p style="color: #666; font-size: 16px; line-height: 1.8; margin: 0 0 30px 0; text-align: center;">
                    Recibimos una solicitud para restablecer la contraseña de tu cuenta en TAMATS. 
                    Utiliza el siguiente código para continuar con el proceso:
                </p>
                
                <!-- Code Box -->
                <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 30px;">
                    <tr>
                        <td style="background: linear-gradient(135deg, #fdf4ff 0%, #faf5ff 100%); border-radius: 20px; padding: 35px; text-align: center; border: 2px dashed #a729d4;">
                            <p style="color: #666; font-size: 14px; margin: 0 0 20px 0; text-transform: uppercase; letter-spacing: 3px; font-weight: 600;">Tu código de verificación</p>
                            <div style="background: linear-gradient(135deg, #a729d4 0%, #ff1c90 100%); border-radius: 16px; padding: 25px 40px; display: inline-block; box-shadow: 0 8px 25px rgba(167, 41, 212, 0.3);">
                                <span style="color: #ffffff; font-size: 42px; font-weight: bold; letter-spacing: 12px; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">{{ $codigo }}</span>
                            </div>
                            <p style="color: #ef4444; font-size: 14px; margin: 20px 0 0 0; font-weight: 500;">
                                ⏱️ Este código expira en <strong>5 minutos</strong>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <p style="color: #666; font-size: 14px; line-height: 1.8; margin: 0 0 25px 0; text-align: center;">
                    Si no solicitaste este cambio, puedes ignorar este correo de forma segura. Tu contraseña permanecerá sin cambios.
                </p>
                
                <!-- Security Notice -->
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="background: linear-gradient(135deg, #fef3c7 0%, #fef9c3 100%); border-left: 4px solid #f59e0b; padding: 20px; border-radius: 0 12px 12px 0;">
                            <p style="color: #92400e; font-size: 14px; margin: 0; line-height: 1.6;">
                                🔒 <strong>Consejo de seguridad:</strong> Nunca compartas este código con nadie. El equipo de TAMATS nunca te pedirá tu código de verificación por ningún medio.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        
        <!-- Footer -->
        <tr>
            <td style="background-color: #1a0a2e; padding: 40px 30px; text-align: center;">
                <p style="color: rgba(255,255,255,0.7); font-size: 14px; margin: 0 0 10px 0;">
                    Con amor, el equipo de TAMATS 💜
                </p>
                <p style="color: rgba(255,255,255,0.5); font-size: 12px; margin: 0 0 15px 0;">
                    © {{ date('Y') }} TAMATS. Todos los derechos reservados.
                </p>
                <p style="color: rgba(255,255,255,0.4); font-size: 11px; margin: 0;">
                    Si tienes problemas, contáctanos en soporte@tamats.com
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
