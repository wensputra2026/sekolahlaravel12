pluginManagement {
    repositories {
        google()
        mavenCentral()
        gradlePluginPortal()
    }
}

dependencyResolutionManagement {
    repositoriesMode.set(RepositoriesMode.FAIL_ON_PROJECT_REPOS)
    repositories {
        google()
        mavenCentral()
    }
}

rootProject.name = "SMANBenlutuMobileV2"

include(
    ":app",
    ":designsystem",
    ":navigation",
    ":di",
    ":core:common",
    ":core:network",
    ":core:datastore",
    ":core:database",
    ":core:camera",
    ":domain",
    ":data",
    ":feature:auth",
    ":feature:dashboard",
    ":feature:attendance",
    ":feature:guruwali",
    ":feature:academic",
    ":feature:library",
    ":feature:services"
)
