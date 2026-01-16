<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Bienvenido a TAMATS!</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f5f5;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff;">
        <!-- Header con gradiente -->
        <tr>
            <td style="background: linear-gradient(135deg, #a729d4 0%, #ff1c90 100%); padding: 50px 30px; text-align: center;">
                <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center;">
                    <span style="font-size: 40px;">💕</span>
                </div>
                <h1 style="color: #ffffff; margin: 0; font-size: 36px; letter-spacing: 4px; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">TAMATS</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0; font-size: 16px; font-weight: 300;">Encuentra tu conexión perfecta</p>
            </td>
        </tr>
        
        <!-- Contenido principal -->
        <tr>
            <td style="padding: 50px 40px;">
                <!-- Saludo -->
                <h2 style="color: #1a0a2e; margin: 0 0 20px 0; font-size: 28px; text-align: center;">
                    ¡Bienvenido/a, {{ $nombre }}! 🎉
                </h2>
                
                <p style="color: #666; font-size: 16px; line-height: 1.8; margin: 0 0 30px 0; text-align: center;">
                    Tu cuenta ha sido creada exitosamente. Estamos emocionados de tenerte en nuestra comunidad donde miles de personas buscan conexiones genuinas.
                </p>

                <!-- Características destacadas -->
                <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 30px;">
                    <tr>
                        <td style="padding: 20px; background: linear-gradient(135deg, #fdf4ff 0%, #faf5ff 100%); border-radius: 16px; border-left: 4px solid #a729d4;">
                            <h3 style="color: #a729d4; margin: 0 0 15px 0; font-size: 18px;">✨ ¿Qué puedes hacer en TAMATS?</h3>
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding: 8px 0;">
                                        <span style="color: #22c55e; font-size: 18px; margin-right: 10px;">💜</span>
                                        <span style="color: #333; font-size: 14px;">Descubre perfiles compatibles con tus intereses</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0;">
                                        <span style="color: #22c55e; font-size: 18px; margin-right: 10px;">💬</span>
                                        <span style="color: #333; font-size: 14px;">Chatea con tus matches en tiempo real</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0;">
                                        <span style="color: #22c55e; font-size: 18px; margin-right: 10px;">📸</span>
                                        <span style="color: #333; font-size: 14px;">Comparte fotos y momentos especiales</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0;">
                                        <span style="color: #22c55e; font-size: 18px; margin-right: 10px;">🔒</span>
                                        <span style="color: #333; font-size: 14px;">Tu privacidad siempre protegida</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <!-- Próximos pasos -->
                <div style="background-color: #f8fafc; border-radius: 16px; padding: 25px; margin-bottom: 30px;">
                    <h3 style="color: #333; margin: 0 0 20px 0; font-size: 18px; text-align: center;">🚀 Completa tu perfil para empezar</h3>
                    
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="33%" style="text-align: center; padding: 10px;">
                                <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #ff1c90, #a729d4); border-radius: 50%; margin: 0 auto 10px; line-height: 50px; color: white; font-weight: bold; font-size: 18px;">1</div>
                                <p style="color: #666; font-size: 13px; margin: 0;">Sube tu mejor foto</p>
                            </td>
                            <td width="33%" style="text-align: center; padding: 10px;">
                                <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #ff1c90, #a729d4); border-radius: 50%; margin: 0 auto 10px; line-height: 50px; color: white; font-weight: bold; font-size: 18px;">2</div>
                                <p style="color: #666; font-size: 13px; margin: 0;">Agrega tus intereses</p>
                            </td>
                            <td width="33%" style="text-align: center; padding: 10px;">
                                <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #ff1c90, #a729d4); border-radius: 50%; margin: 0 auto 10px; line-height: 50px; color: white; font-weight: bold; font-size: 18px;">3</div>
                                <p style="color: #666; font-size: 13px; margin: 0;">¡Empieza a explorar!</p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Botón CTA -->
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="text-align: center; padding: 20px 0;">
                            <a href="#" style="display: inline-block; background: linear-gradient(135deg, #ff1c90 0%, #a729d4 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 30px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 15px rgba(167, 41, 212, 0.4);">
                                Abrir TAMATS 💕
                            </a>
                        </td>
                    </tr>
                </table>

                <!-- Mensaje motivacional -->
                <div style="text-align: center; margin-top: 30px; padding: 20px; background: linear-gradient(135deg, #fef3c7 0%, #fef9c3 100%); border-radius: 12px;">
                    <p style="color: #92400e; font-size: 15px; margin: 0; font-style: italic;">
                        "El amor no se busca, se encuentra cuando menos lo esperas" 💫
                    </p>
                </div>
            </td>
        </tr>
        
        <!-- Footer -->
        <tr>
            <td style="background-color: #1a0a2e; padding: 40px 30px; text-align: center;">
                <!-- Redes sociales (iconos simulados) -->
                <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 20px;">
                    <tr>
                        <td style="text-align: center;">
                            <span style="display: inline-block; width: 40px; height: 40px; background: rgba(255,255,255,0.1); border-radius: 50%; line-height: 40px; margin: 0 5px; font-size: 18px;">📱</span>
                            <span style="display: inline-block; width: 40px; height: 40px; background: rgba(255,255,255,0.1); border-radius: 50%; line-height: 40px; margin: 0 5px; font-size: 18px;">📷</span>
                            <span style="display: inline-block; width: 40px; height: 40px; background: rgba(255,255,255,0.1); border-radius: 50%; line-height: 40px; margin: 0 5px; font-size: 18px;">🐦</span>
                        </td>
                    </tr>
                </table>
                
                <p style="color: rgba(255,255,255,0.7); font-size: 14px; margin: 0 0 10px 0;">
                    Con amor, el equipo de TAMATS 💜
                </p>
                <p style="color: rgba(255,255,255,0.5); font-size: 12px; margin: 0 0 15px 0;">
                    © {{ date('Y') }} TAMATS. Todos los derechos reservados.
                </p>
                <p style="color: rgba(255,255,255,0.4); font-size: 11px; margin: 0;">
                    Este correo fue enviado a {{ $correo }}<br>
                    Si no creaste esta cuenta, por favor ignora este mensaje.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
