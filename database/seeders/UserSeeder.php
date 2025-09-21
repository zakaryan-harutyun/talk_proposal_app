<template>
    <div class="home-container">
        <h1>Welcome to the Talk Proposal Review Application!</h1>
        <p v-if="!authStore.isLoggedIn">Please log in or register to continue.</p>
        <p v-else>Redirecting to your dashboard...</p>
    </div>
</template>

<script lang="ts">
    import { defineComponent, onMounted, watch, ref, nextTick } from 'vue'
    import { useRouter } from 'vue-router'
    import { useAuthStore } from '../stores/auth'

    export default defineComponent({
        name: 'HomeView',
        setup() {
            const authStore = useAuthStore()
            const router = useRouter()

            const redirectInProgress = ref(false)

            const redirectBasedOnRole = () => {
                if (authStore.isLoggedIn && authStore.user && authStore.user.role?.name) {
                    const userRole = authStore.user.role.name
                    if (userRole === 'Speaker') {
                        router.push('/speaker-dashboard')
                    } else if (userRole === 'Reviewer') {
                        router.push('/reviewer-dashboard')
                    } else if (userRole === 'Administrator') {
                        router.push('/admin-dashboard')
                    }
                }
            }

            watch(
                () => ({
                    isLoggedIn: authStore.isLoggedIn,
                    role: authStore.user?.role?.name
                }),
                (state) => {
                    if (state.isLoggedIn && state.role && !redirectInProgress.value) {
                        redirectInProgress.value = true
                        nextTick(() => {
                            const role = state.role
                            if (role === 'Speaker') {
                                router.push('/speaker-dashboard')
                            } else if (role === 'Reviewer') {
                                router.push('/reviewer-dashboard')
                            } else if (role === 'Administrator') {
                                router.push('/admin-dashboard')
                            }
                        })
                    }
                },
                { immediate: true, deep: true }
            )

            onMounted(() => {
                if (authStore.isLoggedIn) {
                    redirectBasedOnRole()
                }
            })

            return {
                authStore
            }
        }
    })
</script>

<style scoped>
    .home-container {
        text-align: center;
        margin-top: 50px;
    }

    h1 {
        color: #333;
    }

    p {
        color: #666;
    }
</style>
