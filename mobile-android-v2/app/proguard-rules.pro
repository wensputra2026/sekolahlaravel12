# Keep Kotlin Serialization & DTOs
-keepattributes *Annotation*, InnerClasses
-dontnote kotlinx.serialization.AnnotationsKt

-keepclassmembers class kotlinx.serialization.json.** {
    *** Companion;
}
-keepclasseswithmembers class kotlinx.serialization.json.** {
    kotlinx.serialization.KSerializer serializer(...);
}
-keep,includedescriptorclasses class com.smanbenlutu.portal.core.network.dto.**$$serializer { *; }
-keepclassmembers class com.smanbenlutu.portal.core.network.dto.** {
    *** Companion;
}
-keepclasseswithmembers class com.smanbenlutu.portal.core.network.dto.** {
    kotlinx.serialization.KSerializer serializer(...);
}

# Keep Retrofit service interfaces
-keepattributes Signature, Exceptions
-keep interface com.smanbenlutu.portal.core.network.SmanBenApiService { *; }

# Keep Room entities & DAOs
-keep class com.smanbenlutu.portal.core.database.** { *; }

# Keep WorkManager & HiltWorker
-keep class com.smanbenlutu.portal.worker.** { *; }

# Strip debug Log calls in release APK for security & performance
-assumenosideeffects class android.util.Log {
    public static boolean isLoggable(java.lang.String, int);
    public static int v(...);
    public static int d(...);
    public static int i(...);
}
