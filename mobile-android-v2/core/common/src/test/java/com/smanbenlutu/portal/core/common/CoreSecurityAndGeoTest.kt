package com.smanbenlutu.portal.core.common

import org.junit.Assert.*
import org.junit.Test

class CoreSecurityAndGeoTest {

    @Test
    fun `trusted portal URL validator allows only HTTPS official hosts and relative paths`() {
        assertTrue(UrlSecurityValidator.isTrustedPortalUrl("https://smanben.sch.id/gtk/dashboard"))
        assertTrue(UrlSecurityValidator.isTrustedPortalUrl("https://www.smanben.sch.id/app"))
        assertTrue(UrlSecurityValidator.isTrustedPortalUrl("https://cbt.smanben.sch.id/login"))
        assertTrue(UrlSecurityValidator.isTrustedPortalUrl("https://server.smanben.sch.id/api"))
        assertTrue(UrlSecurityValidator.isTrustedPortalUrl("/gtk/jadwal"))

        // Reject cleartext HTTP, protocol-relative open redirect, lookalike hosts, JS & file schemes
        assertFalse(UrlSecurityValidator.isTrustedPortalUrl("http://smanben.sch.id/gtk/dashboard"))
        assertFalse(UrlSecurityValidator.isTrustedPortalUrl("//evil.com/steal"))
        assertFalse(UrlSecurityValidator.isTrustedPortalUrl("https://evil-smanben.sch.id/"))
        assertFalse(UrlSecurityValidator.isTrustedPortalUrl("https://smanben.sch.id.evil.com/"))
        assertFalse(UrlSecurityValidator.isTrustedPortalUrl("javascript:alert(1)"))
        assertFalse(UrlSecurityValidator.isTrustedPortalUrl("file:///etc/passwd"))
        assertFalse(UrlSecurityValidator.isTrustedPortalUrl(""))
    }

    @Test
    fun `trusted APK URL validator restricts downloads strictly to main HTTPS domain`() {
        assertTrue(UrlSecurityValidator.isTrustedApkDownloadUrl("https://smanben.sch.id/download-apk/file"))
        assertTrue(UrlSecurityValidator.isTrustedApkDownloadUrl("https://www.smanben.sch.id/uploads/apk/app.apk"))

        assertFalse(UrlSecurityValidator.isTrustedApkDownloadUrl("http://smanben.sch.id/download-apk/file"))
        assertFalse(UrlSecurityValidator.isTrustedApkDownloadUrl("https://cbt.smanben.sch.id/evil.apk"))
        assertFalse(UrlSecurityValidator.isTrustedApkDownloadUrl("https://attacker.org/smanben.apk"))
        assertFalse(UrlSecurityValidator.isTrustedApkDownloadUrl(null))
    }

    @Test
    fun `sha256 validator verifies 64 char hex strings`() {
        val valid = "a".repeat(64)
        val validMixed = "0123456789abcdefABCDEF0123456789abcdefABCDEF0123456789abcdefABCD"
        assertTrue(UrlSecurityValidator.isValidSha256(valid))
        assertTrue(UrlSecurityValidator.isValidSha256(validMixed))

        assertFalse(UrlSecurityValidator.isValidSha256("a".repeat(63)))
        assertFalse(UrlSecurityValidator.isValidSha256("z".repeat(64)))
        assertFalse(UrlSecurityValidator.isValidSha256(""))
        assertFalse(UrlSecurityValidator.isValidSha256(null))
    }

    @Test
    fun `geo utils computes accurate Haversine distance and validates coordinates`() {
        val schoolLat = -9.8565
        val schoolLng = 124.2830

        assertEquals(0.0, GeoUtils.distanceMeters(schoolLat, schoolLng, schoolLat, schoolLng), 0.01)

        // ~0.001 degree latitude ≈ 111.2 meters
        val dist = GeoUtils.distanceMeters(schoolLat, schoolLng, schoolLat + 0.001, schoolLng)
        assertTrue("Expected ~111m but got $dist", dist in 105.0..118.0)

        assertTrue(GeoUtils.isValidCoordinate(schoolLat, schoolLng))
        assertFalse(GeoUtils.isValidCoordinate(0.0, 0.0))
        assertFalse(GeoUtils.isValidCoordinate(95.0, 124.0))
        assertFalse(GeoUtils.isValidCoordinate(-9.8, 190.0))
        assertFalse(GeoUtils.isValidCoordinate(Double.NaN, 124.0))

        assertEquals("45 m", GeoUtils.formatDistance(45.2))
        assertEquals("1.25 km", GeoUtils.formatDistance(1250.0))
    }

    @Test
    fun `theme mode parses safely with SYSTEM fallback`() {
        assertEquals(AppThemeMode.DARK, AppThemeMode.fromStorage("dark"))
        assertEquals(AppThemeMode.LIGHT, AppThemeMode.fromStorage("LIGHT"))
        assertEquals(AppThemeMode.SYSTEM, AppThemeMode.fromStorage("unknown"))
        assertEquals(AppThemeMode.SYSTEM, AppThemeMode.fromStorage(null))
    }
}
