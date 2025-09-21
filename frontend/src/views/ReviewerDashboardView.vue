<template>
  <div class="reviewer-dashboard-container">
    <h1>Reviewer Dashboard</h1>
    <p v-if="authStore.user">Welcome, {{ authStore.user.name }} ({{ authStore.user.role.name }}).</p>

    <div class="filters-and-search">
      <div class="filter-group">
        <label for="tag-filter">Filter by Tag:</label>
        <select id="tag-filter" v-model="selectedTagName" @change="debouncedFetchProposals">
          <option value="">All Tags</option>
          <option v-for="tag in availableTags" :key="tag.id" :value="tag.name">
            {{ tag.name }}
          </option>
        </select>
      </div>
      <div class="search-group">
        <label for="title-search">Search by Title:</label>
        <input
          type="text"
          id="title-search"
          v-model="searchTitle"
          @input="debouncedFetchProposals"
          placeholder="Search proposals by title"
        />
      </div>
    </div>

    <div class="proposals-to-review">
      <h2>Proposals to Review</h2>
      <div v-if="proposals.length === 0">
        <p>No proposals available for review.</p>
      </div>
      <div v-else class="proposal-list">
        <div v-for="proposal in proposals" :key="proposal.id" class="proposal-card">
          <h3>{{ proposal.title }}</h3>
          <p><strong>Status:</strong> {{ proposal.status }}</p>
          <p v-if="proposal.user"><strong>Speaker:</strong> {{ proposal.user.name }}</p>
          <p>{{ proposal.description }}</p>
          <div class="tags">
            <span v-for="tag in proposal.tags" :key="tag.id" class="tag">{{ tag.name }}</span>
          </div>
          <a v-if="proposal.file_path" :href="getFileUrl(proposal.file_path)" target="_blank">View File</a>

          <div class="review-section">
            <h4>Submit Review</h4>
            <div class="form-group">
              <label :for="'rating-' + proposal.id">Rating (1-10):</label>
              <input
                type="number"
                :id="'rating-' + proposal.id"
                v-model.number="newReviews[proposal.id].rating"
                min="1"
                max="10"
                required
              />
              <p v-if="reviewErrors[proposal.id]?.rating" class="error-message">{{ reviewErrors[proposal.id].rating[0] }}</p>
            </div>
            <div class="form-group">
              <label :for="'comment-' + proposal.id">Comment:</label>
              <textarea
                :id="'comment-' + proposal.id"
                v-model="newReviews[proposal.id].comment"
              ></textarea>
              <p v-if="reviewErrors[proposal.id]?.comment" class="error-message">{{ reviewErrors[proposal.id].comment[0] }}</p>
            </div>
            <p v-if="reviewErrors[proposal.id]?.general" class="error-message">{{ reviewErrors[proposal.id].general }}</p>
            <button @click="submitReview(proposal.id)">Submit Review</button>
          </div>
          <div v-if="proposal.reviews && proposal.reviews.length > 0" class="existing-reviews">
            <h4>Existing Reviews:</h4>
            <div v-for="review in proposal.reviews" :key="review.id" class="review-card">
              <p v-if="review.reviewer"><strong>Reviewer:</strong> {{ review.reviewer.name }}</p>
              <p><strong>Rating:</strong> {{ review.rating }}/10</p>
              <p v-if="review.comment"><strong>Comment:</strong> {{ review.comment }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script lang="ts">
import { defineComponent, ref, onMounted, reactive } from 'vue'
import axios from 'axios'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { debounce } from 'lodash'

interface User {
  id: number
  name: string
  email: string
  role: { name: string }
}

interface Tag {
  id: number
  name: string
}

interface Reviewer {
  id: number;
  name: string;
}

interface Review {
  id: number
  reviewer_id: number
  proposal_id: number
  rating: number
  comment: string | null
  reviewer: Reviewer
}

interface Proposal {
  id: number
  user_id: number
  title: string
  description: string
  file_path: string | null
  status: string
  tags: Tag[]
  user: User
  reviews: Review[]
}

export default defineComponent({
  name: 'ReviewerDashboardView',
  setup() {
    const user = ref<User | null>(null)
    const proposals = ref<Proposal[]>([])
    const availableTags = ref<Tag[]>([])
    const selectedTagName = ref<string>('')
    const searchTitle = ref<string>('')
    const newReviews = reactive<{ [key: number]: { rating: number; comment: string } }>({})
    const reviewErrors = reactive<{ [key: number]: { rating?: string[], comment?: string[], general?: string } }>({})
    const router = useRouter()

    const getFileUrl = (filePath: string) => {
      return `${import.meta.env.VITE_API_BASE_URL.replace('/api', '')}/storage/${filePath}`
    }
    const authStore = useAuthStore()

    const fetchUserData = async () => {
      if (!authStore.isLoggedIn || !authStore.user) {
        router.push('/login')
        return
      }
      user.value = authStore.user
      if (user.value?.role.name !== 'Reviewer') {
        router.push('/home')
      }
    }

    const fetchTags = async () => {
      try {
        const token = localStorage.getItem('access_token')
        if (!token) {
          router.push('/login')
          return
        }
        const response = await axios.get(`${import.meta.env.VITE_API_BASE_URL}/tags`)
        availableTags.value = response.data.data || response.data
      } catch (error) {
        console.error('Failed to fetch tags:', error)
      }
    }

    const fetchProposals = async () => {
      try {
        const token = localStorage.getItem('access_token')
        if (!token) {
          router.push('/login')
          return
        }

        let url = `${import.meta.env.VITE_API_BASE_URL}/proposals`
        const params: { [key: string]: string } = {}

        if (selectedTagName.value) {
          params.tags = selectedTagName.value
        }
        if (searchTitle.value) {
          params.search = searchTitle.value
        }

        const queryString = Object.keys(params).length > 0
          ? '?' + new URLSearchParams(params).toString()
          : '';

        const response = await axios.get(url, {
          params: params
        })
        proposals.value = response.data.data || response.data

        proposals.value.forEach((proposal) => {
          if (!newReviews[proposal.id]) {
            newReviews[proposal.id] = { rating: 1, comment: '' }
          }

          if (reviewErrors[proposal.id]) {
            delete reviewErrors[proposal.id];
          }
        })
      } catch (error) {
        console.error('Failed to fetch proposals:', error)
        alert('Failed to load proposals. Please try again.')
      }
    }

    const debouncedFetchProposals = debounce(fetchProposals, 300)

    const submitReview = async (proposalId: number) => {

      if (reviewErrors[proposalId]) {
        delete reviewErrors[proposalId];
      }
      reviewErrors[proposalId] = { general: '' };

      try {
        const token = localStorage.getItem('access_token')
        if (!token) {
          router.push('/login')
          return
        }

        const reviewData = newReviews[proposalId]

        await axios.post(`${import.meta.env.VITE_API_BASE_URL}/proposals/${proposalId}/reviews`, reviewData)
        alert('Review submitted successfully!')
        await fetchProposals()
      } catch (error: any) {
        console.error('Review submission failed:', error)
        if (error.response && error.response.status === 422) {
          const errors = error.response.data.errors
          reviewErrors[proposalId] = {};
          for (const key in errors) {
            if (errors.hasOwnProperty(key)) {
              reviewErrors[proposalId][key] = errors[key]
            }
          }
        } else if (error.response && error.response.data.message) {
          reviewErrors[proposalId] = { general: error.response.data.message };
        } else {
          reviewErrors[proposalId] = { general: 'An unexpected error occurred.' };
        }
      }
    }

    onMounted(async () => {
      await fetchUserData()
      await fetchTags()
      await fetchProposals()
    })

    return {
      user: authStore.user,
      authStore,
      proposals,
      availableTags,
      selectedTagName,
      searchTitle,
      newReviews,
      reviewErrors,
      debouncedFetchProposals,
      submitReview,
      getFileUrl
    }
  }
})
</script>

<style scoped>
.reviewer-dashboard-container {
  max-width: 1000px;
  margin: 50px auto;
  padding: 20px;
  background-color: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

h1, h2 {
  text-align: center;
  color: #333;
  margin-bottom: 20px;
}

p {
  text-align: center;
  color: #666;
}

.filters-and-search {
  display: flex;
  gap: 20px;
  margin-bottom: 30px;
  justify-content: center;
  flex-wrap: wrap;
}

.filter-group,
.search-group {
  display: flex;
  flex-direction: column;
  min-width: 200px;
}

.filters-and-search label {
  margin-bottom: 5px;
  font-weight: bold;
}

.filters-and-search select,
.filters-and-search input[type="text"] {
  padding: 8px;
  border: 1px solid #ddd;
  border-radius: 4px;
}

.proposals-to-review {
  margin-top: 40px;
}

.proposal-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
}

.proposal-card {
  background-color: #f0f0f0;
  padding: 15px;
  border-radius: 8px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  display: flex;
  flex-direction: column;
}

.proposal-card h3 {
  margin-top: 0;
  color: #333;
}

.proposal-card p {
  text-align: left;
  font-size: 0.9em;
  color: #555;
}

.tags {
  margin-top: 10px;
  margin-bottom: 10px;
}

.tag {
  display: inline-block;
  background-color: #e2e8f0;
  color: #4a5568;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 0.8em;
  margin-right: 5px;
  margin-bottom: 5px;
}

.review-section {
  margin-top: 15px;
  padding-top: 15px;
  border-top: 1px solid #e0e0e0;
}

.review-section h4 {
  margin-top: 0;
  margin-bottom: 10px;
  color: #333;
}

.review-section .form-group {
  margin-bottom: 10px;
}

.review-section label {
  font-weight: normal;
  font-size: 0.9em;
}

.review-section input[type="number"],
.review-section textarea {
  width: calc(100% - 20px);
  padding: 8px;
  border: 1px solid #ddd;
  border-radius: 4px;
  box-sizing: border-box;
}

.review-section button {
  width: auto;
  padding: 8px 15px;
  background-color: #28a745;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 0.9em;
  margin-top: 10px;
}

.review-section button:hover {
  background-color: #218838;
}

.existing-reviews {
  margin-top: 20px;
  border-top: 1px dashed #e0e0e0;
  padding-top: 15px;
}

.existing-reviews h4 {
  margin-top: 0;
  margin-bottom: 10px;
  color: #333;
}

.review-card {
  background-color: #e9ecef;
  padding: 10px;
  border-radius: 4px;
  margin-bottom: 10px;
  font-size: 0.9em;
}

.review-card p {
  margin: 0;
}

@media (max-width: 768px) {
  .reviewer-dashboard-container {
    margin: 20px;
    padding: 15px;
  }

  .filters-and-search {
    flex-direction: column;
    gap: 15px;
  }

  .proposal-list {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .filters-and-search input[type="text"],
  .filters-and-search select,
  .review-section input[type="number"],
  .review-section textarea {
    width: 100%; /* Ensure full width on very small screens */
  }
}

.error-message {
  color: red;
  font-size: 0.85em;
  margin-top: 5px;
}
</style>
