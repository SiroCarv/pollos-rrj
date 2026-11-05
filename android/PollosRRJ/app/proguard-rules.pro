# Gson usa reflexión sobre los modelos de la API: si activa minify en release, conserve estas clases.
-keep class bo.pollosrrj.app.data.** { *; }
-keepattributes Signature
-keepattributes *Annotation*
