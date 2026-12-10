package com.smanbenlutu.portal.feature.auth

import com.smanbenlutu.portal.core.common.AppResult
import com.smanbenlutu.portal.core.common.AppThemeMode
import com.smanbenlutu.portal.domain.model.ActiveYear
import com.smanbenlutu.portal.domain.model.RoleOption
import com.smanbenlutu.portal.domain.model.SessionInfo
import com.smanbenlutu.portal.domain.model.UserProfile
import com.smanbenlutu.portal.domain.repository.AuthRepository
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.test.StandardTestDispatcher
import kotlinx.coroutines.test.advanceUntilIdle
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.runTest
import kotlinx.coroutines.test.setMain
import org.junit.After
import org.junit.Assert.*
import org.junit.Before
import org.junit.Test

@OptIn(ExperimentalCoroutinesApi::class)
class AuthViewModelTest {
    private val dispatcher = StandardTestDispatcher()

    @Before
    fun setUp() {
        Dispatchers.setMain(dispatcher)
    }

    @After
    fun tearDown() {
        Dispatchers.resetMain()
    }

    private fun sampleUser(baseRole: String = "gtk", activeRole: String = "gtk") = UserProfile(
        id = 1L,
        name = "Budi Santoso",
        email = "budi@smanben.sch.id",
        baseRole = baseRole,
        activeRole = activeRole,
        roleLabel = "Guru / GTK",
        identityLabel = "NIP",
        identityNumber = "198501012010011001",
        subDetail = "Guru Matematika",
        avatarUrl = null,
        idGtk = 10L,
        idSiswa = null,
        isGuruWali = true,
        needsFaceEnroll = false,
        mustChangePassword = false,
    )

    private class FakeAuthRepo(
        var hasStoredSession: Boolean = false,
        var loginResult: AppResult<SessionInfo>? = null,
        var meResult: AppResult<SessionInfo>? = null,
    ) : AuthRepository {
        var logoutCount = 0
        var lastRememberSession: Boolean? = null

        override val isLoggedIn: Flow<Boolean> = MutableStateFlow(false)
        override val activeRole: Flow<String> = MutableStateFlow("")
        override val themeMode: Flow<AppThemeMode> = MutableStateFlow(AppThemeMode.SYSTEM)
        override val notificationsEnabled: Flow<Boolean> = MutableStateFlow(true)

        override suspend fun hydrateSession(): Boolean = hasStoredSession
        override suspend fun login(login: String, password: String, rememberSession: Boolean): AppResult<SessionInfo> {
            lastRememberSession = rememberSession
            return loginResult ?: AppResult.Error("Invalid")
        }
        override suspend fun fetchMe(): AppResult<SessionInfo> = meResult ?: AppResult.Error("No session")
        override suspend fun switchRole(roleSlug: String): AppResult<SessionInfo> = meResult ?: AppResult.Error("Err")
        override suspend fun createWebHandoffUrl(redirectPath: String): AppResult<String> = AppResult.Success("https://smanben.sch.id/app")
        override suspend fun logout() { logoutCount++ }
        override suspend fun setThemeMode(mode: AppThemeMode) = Unit
        override suspend fun setNotificationsEnabled(enabled: Boolean) = Unit
        override suspend fun clearLocalCaches() = Unit
    }

    @Test
    fun `empty login credentials fail fast with Indonesian validation error`() = runTest {
        val repo = FakeAuthRepo()
        val vm = AuthViewModel(repo)
        var calledSuccess = false

        vm.login("   ", "", rememberSession = true) { calledSuccess = true }
        advanceUntilIdle()

        assertFalse(calledSuccess)
        assertNotNull(vm.uiState.value.errorMessage)
    }

    @Test
    fun `multi-role GTK login triggers role picker and forwards rememberSession flag`() = runTest {
        val session = SessionInfo(
            user = sampleUser("gtk", "gtk"),
            availableRoles = listOf(RoleOption("gtk", "Guru / GTK"), RoleOption("wali-kelas", "Wali Kelas")),
            activeYear = ActiveYear(12, "2026/2027", "Ganjil"),
        )
        val repo = FakeAuthRepo(loginResult = AppResult.Success(session))
        val vm = AuthViewModel(repo)
        var pickedFlag: Boolean? = null

        vm.login("budi@smanben.sch.id", "secret123", rememberSession = false) { pickedFlag = it }
        advanceUntilIdle()

        assertEquals(true, pickedFlag)
        assertEquals(false, repo.lastRememberSession)
        assertTrue(vm.uiState.value.isAuthenticated)
    }

    @Test
    fun `expired 401 token on cold start logs out cleanly and redirects to login`() = runTest {
        val repo = FakeAuthRepo(
            hasStoredSession = true,
            meResult = AppResult.Error("Sesi Anda telah berakhir. Silakan masuk kembali."),
        )
        val vm = AuthViewModel(repo)
        var unauthCalled = false

        vm.checkExistingSession(
            onAuthenticated = { fail("Should not authenticate on expired session") },
            onUnauthenticated = { unauthCalled = true },
        )
        advanceUntilIdle()

        assertTrue(unauthCalled)
        assertEquals(1, repo.logoutCount)
        assertFalse(vm.uiState.value.isAuthenticated)
    }

    @Test
    fun `offline cold start with valid local token allows cached access without wiping session`() = runTest {
        val repo = FakeAuthRepo(
            hasStoredSession = true,
            meResult = AppResult.Error("Tidak ada koneksi internet."),
        )
        val vm = AuthViewModel(repo)
        var authCalled = false

        vm.checkExistingSession(
            onAuthenticated = { authCalled = true },
            onUnauthenticated = { fail("Should preserve offline session") },
        )
        advanceUntilIdle()

        assertTrue(authCalled)
        assertEquals(0, repo.logoutCount)
    }
}
