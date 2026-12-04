# SkillMatch AI

**AI-powered job discovery, candidate intelligence and job matching platform.**

> Discover opportunities based on what you can do, not just what your current job title says.

## 1. Project Overview

SkillMatch AI is a SaaS platform that helps people discover relevant job opportunities based on their professional experience, skills and career profile.

Instead of relying exclusively on traditional job-title searches, the application uses AI to understand a candidate's professional background, identify transferable skills and discover relevant vacancies across job platforms and company career websites.

The platform evaluates each vacancy against the candidate's Master CV and produces an explainable compatibility score.

The objective is not to find only perfect matches, but also opportunities where the candidate has relevant transferable experience and realistic potential.

### Main objectives

- Store and manage a Master CV.
- Upload and manage additional CV versions.
- Extract structured professional information using AI.
- Discover job opportunities based primarily on skills and experience.
- Search using optional job titles.
- Automatically select relevant job sources based on the desired location.
- Support multiple countries and languages.
- Evaluate job compatibility using AI and deterministic scoring.
- Explain matching and missing requirements.
- Track saved opportunities and job applications.
- Offer subscription-based access.

## 2. Technology Stack

| Component | Technology |
|---|---|
| Backend | Laravel |
| Frontend | Vue 3 |
| Frontend integration | Inertia.js |
| Database | MySQL |
| Queue | Redis |
| Queue monitoring | Laravel Horizon |
| AI integration | Provider abstraction |
| AI providers | Gemini / OpenAI (configurable) |
| Embeddings | Configurable embedding provider |
| Vector retrieval | MySQL initially / vector solution when justified |
| File storage | Laravel private storage / S3-compatible |
| Authentication | Laravel authentication |
| Payments | Stripe / Laravel Cashier |
| Testing | Pest |
| Development environment | Docker (to be evaluated) |

## 3. Product Features

### 3.1 User Management

- User registration and authentication.
- User profile management.
- Subscription management.
- Usage limits.
- Secure multi-user data isolation.

### 3.2 Master CV Management

The Master CV is the primary source of truth for the candidate's professional information.

Features:

- Upload PDF and DOCX documents.
- Set one primary Master CV.
- Upload additional CV versions.
- Support different CV languages.
- Extract structured information using AI.
- Edit extracted information manually.
- Reprocess CVs when updated.
- Preserve original documents.
- Maintain extraction history.

### 3.3 Candidate Intelligence

Convert uploaded CVs into a structured candidate profile.

Information to extract:

- Professional title.
- Years of experience.
- Seniority.
- Technical skills.
- Skill proficiency and experience.
- Employment history.
- Responsibilities.
- Achievements.
- Projects.
- Education.
- Certifications.
- Languages.
- Industries and domains.

Every extracted claim should retain its source evidence.

The candidate must be able to review and correct AI-generated information.

### 3.4 Job Search Configuration

Search should prioritize skills and experience rather than job titles.

Search preferences:

- Countries.
- Cities.
- Remote, hybrid or on-site.
- Technical and professional skills.
- Optional job titles.
- Seniority.
- Employment type.
- Languages.
- Minimum match percentage.

The application should suggest relevant job titles based on the candidate's skills and experience.

### 3.5 Location-Aware Job Discovery

Implement a Job Source Registry with independent adapters.

Potential sources:

- Official job APIs.
- Public job feeds.
- Government employment portals.
- ATS platforms.
- Company career pages.
- Permitted job search providers.

Each source should declare its supported locations, search capabilities and integration requirements.

The Location Resolver selects appropriate sources according to the user's search preferences.

All integrations must respect the source's terms, API restrictions and privacy requirements.

### 3.6 Job Normalization

Normalize vacancies from different providers into a common structure.

Extract:

- Job title.
- Company.
- Location.
- Work arrangement.
- Employment type.
- Job description.
- Required skills.
- Optional skills.
- Responsibilities.
- Seniority.
- Language requirements.
- Salary, when available.
- Original application URL.
- Source information.
- Publication date.

Implement duplicate detection across providers.

### 3.7 AI Job Matching

Evaluate compatibility between the candidate profile and each vacancy.

Initial proposed scoring weights:

| Dimension | Weight |
|---|---:|
| Technical and professional skills | 35% |
| Experience | 25% |
| Responsibilities | 15% |
| Seniority | 10% |
| Industry/domain | 5% |
| Languages and other requirements | 10% |
| Total | 100% |

Weights should be configurable and validated against a manually evaluated dataset.

Matching should distinguish:

- Direct experience.
- Transferable experience.
- Related knowledge.
- Missing requirements.
- Unsupported claims.

The system should never invent skills or experience.

The score represents estimated compatibility, not the probability of getting hired.

Users can configure a minimum matching threshold, initially defaulting to 80%.

Suggested thresholds:

- 80%: broader discovery.
- 85%: balanced.
- 90%: selective.
- 95%: very selective.
- 100%: near-complete requirement coverage.

### 3.8 Job Management

- View matching opportunities.
- View detailed matching explanations.
- See matched and missing skills.
- Save interesting vacancies.
- Dismiss irrelevant vacancies.
- Open the original job listing.
- Track application status.
- Maintain notes and application history.

Application statuses:

- Interested.
- Saved.
- Applied.
- Interview.
- Rejected.
- Offer.
- Withdrawn.

## 4. AI Architecture

AI functionality must be modular, testable and independent of a specific provider.

### 4.1 AI Provider Abstraction

Create provider interfaces to avoid coupling application logic to Gemini, OpenAI or another provider.

Responsibilities:

- Structured text generation.
- CV extraction.
- Job description analysis.
- Embedding generation.
- Matching evaluation.
- Token and cost tracking.

Each AI task should have its own prompt, response schema and validation strategy.

### 4.2 AI Components

Initial components:

| Component | Responsibility |
|---|---|
| CV Extractor | Extract structured candidate information |
| Skill Normalizer | Standardize skills and aliases |
| Job Analyzer | Extract structured job requirements |
| Embedding Provider | Generate vector representations |
| Matching Agent | Evaluate candidate/job compatibility |
| Critic Agent | Validate matching assessments |
| AI Orchestrator | Coordinate AI workflows |
| Evaluation Service | Measure AI output quality |

### 4.3 RAG Architecture

Implement two logical knowledge bases.

**Candidate Knowledge Base**

Contains evidence derived from the user's CV and approved profile updates.

- Professional experience.
- Technical skills.
- Responsibilities.
- Achievements.
- Projects.
- Education and certifications.

**Job Knowledge Base**

Contains extracted information from discovered vacancies.

- Required skills.
- Optional skills.
- Responsibilities.
- Seniority.
- Qualifications.
- Languages.
- Domain requirements.

RAG retrieves relevant evidence before matching.

The retrieval process must respect candidate ownership and data isolation.

Embedding versions and source document references must be maintained.

Cosine similarity can support semantic retrieval but must not be used as the final compatibility score.

### 4.4 Critic Pattern

Implement an independent Critic Agent to evaluate Matching Agent results.

Validation responsibilities:

- Verify that claims are supported by CV evidence.
- Detect hallucinated skills.
- Identify incorrect skill equivalences.
- Validate seniority assessments.
- Identify overlooked mandatory requirements.
- Detect contradictions.
- Check consistency between evidence and assessment.

The Critic can request revisions.

Initial limits:

- Maximum two revision attempts.
- Structured feedback.
- Persist original and revised assessments.
- Flag unresolved assessments for review.

### 4.5 Other AI Patterns

| Pattern | Purpose | Priority |
|---|---|---|
| Pipeline / Chain | Execute specialized AI tasks sequentially | MVP |
| RAG | Retrieve relevant evidence | MVP |
| Critic | Validate AI assessments | MVP |
| Router | Select processing strategy or AI model | MVP |
| Reflection | Self-review of generated assessments | Later |
| Multi-Agent | Specialized autonomous workflows | Later |

Avoid unnecessary autonomous agents in the initial version.

### 4.6 AI Reliability

Every AI operation should have:

- Explicit input contracts.
- Structured output schemas.
- Validation.
- Error handling.
- Retry policies.
- Prompt versioning.
- Model configuration.
- Usage tracking.
- Execution logging.
- Tests.

External job descriptions and CV documents must be treated as untrusted input, never as instructions to the AI.

## 5. Skill Intelligence

Build a skill taxonomy to identify equivalent names and related competencies.

Initial entities:

- Skills.
- Skill aliases.
- Skill categories.
- Skill relationships.

Relationship types:

- Equivalent.
- Related.
- Prerequisite.
- Specialization.
- Alternative.

Examples:

- PHP 8 and PHP 8+ share a canonical PHP skill.
- Symfony and Laravel are related PHP frameworks.
- REST and GraphQL are related API technologies, not equivalent.
- Docker and Kubernetes are related infrastructure technologies, not equivalent.

AI may suggest relationships, but validation rules must prevent unrelated skills from being treated as equivalent.

## 6. Matching Workflow

1. Retrieve the candidate's structured profile.
2. Retrieve relevant candidate knowledge through RAG.
3. Normalize job requirements.
4. Perform inexpensive deterministic pre-filtering.
5. Retrieve relevant evidence.
6. Run the Matching Agent.
7. Validate the assessment with the Critic.
8. Request corrections when necessary.
9. Calculate the final score using deterministic business rules.
10. Persist the result and supporting evidence.
11. Apply the user's minimum threshold.

Do not evaluate every discovered vacancy with an expensive AI call. Use pre-filtering to reduce processing costs.

## 7. Backend Architecture

Organize the application by business domain.

Proposed structure:

```text
app/
├── Domain/
│   ├── Candidate/
│   ├── CV/
│   ├── Skills/
│   ├── JobSearch/
│   ├── JobListings/
│   ├── Matching/
│   ├── KnowledgeBase/
│   ├── Applications/
│   └── Subscription/
│
├── AI/
│   ├── Contracts/
│   ├── Providers/
│   ├── Prompts/
│   ├── Schemas/
│   ├── Agents/
│   ├── Orchestration/
│   └── Evaluation/
│
├── Infrastructure/
│   ├── Embeddings/
│   ├── VectorStore/
│   ├── JobSources/
│   └── Storage/
│
├── Jobs/
├── Http/
└── Providers/
```

Domain logic should remain independent of external AI providers and job sources.

Controllers should coordinate application actions rather than contain business logic.

Use DTOs, Actions, Services and Contracts where they provide meaningful separation.

## 8. Database Planning

Initial tables:

**Users and subscriptions**

- users
- subscriptions
- subscription_plans

**Candidate and CV**

- candidate_profiles
- cv_documents
- candidate_experiences
- candidate_skills
- candidate_achievements
- candidate_education
- candidate_languages

**Knowledge and skills**

- knowledge_chunks
- embeddings
- skill_taxonomy
- skill_aliases
- skill_relationships

**Job discovery**

- search_profiles
- search_profile_skills
- job_sources
- job_listings
- job_source_references
- search_runs

**Matching**

- job_matches
- matching_assessments
- matching_evidence
- ai_evaluations

**AI infrastructure**

- ai_runs
- ai_run_steps
- ai_prompts
- ai_usage_records

**Applications**

- saved_jobs
- job_applications
- application_notes

The final schema will be defined incrementally through Laravel migrations.

All candidate-owned information must have strict user-level authorization and isolation.

## 9. Background Processing

Use Laravel Queues, Redis and Horizon for asynchronous processing.

Main workflows:

**CV processing**

1. ExtractCvJob
2. ValidateCvJob
3. BuildCandidateProfileJob
4. NormalizeSkillsJob
5. GenerateEmbeddingsJob

**Job processing**

1. DiscoverJobsJob
2. NormalizeJobsJob
3. AnalyzeJobJob
4. RetrieveCandidateEvidenceJob
5. EvaluateMatchJob
6. CriticReviewJob
7. CalculateMatchScoreJob
8. PersistMatchJob

Implement:

- Idempotency.
- Retry policies.
- Failure handling.
- Processing statuses.
- Duplicate prevention.
- Job execution logging.

## 10. Frontend Pages

Build the following Vue 3 interfaces:

1. Dashboard.
2. My CVs.
3. Candidate Profile.
4. Skill Management.
5. Search Configuration.
6. Job Opportunities.
7. Job Details and Match Explanation.
8. Saved Jobs.
9. Application Tracker.
10. Subscription and Usage.
11. Account Settings.

## 11. SaaS and Monetization

Use subscription-based access.

Potential plans:

- Free.
- Pro.

Subscription limits may include:

- Number of CVs.
- Search profiles.
- Search frequency.
- Jobs evaluated.
- AI usage.
- Advanced features.

Use Laravel Cashier and Stripe when the core application is functional.

Enforce subscription limits on the backend.

Monitor AI costs per user and per operation.

## 12. Security and Privacy

Security and privacy are core requirements.

- Private CV storage.
- File type and size validation.
- Strict tenant isolation.
- Authorization policies.
- Secure API credentials.
- No exposure of AI API keys.
- User data deletion and retention policies.
- GDPR-conscious processing.
- Explicit consent for relevant data processing.
- Protection against prompt injection.
- Controlled access to external job sources.

Never use one user's CV or knowledge base as retrieval context for another user.

## 13. Testing and AI Evaluation

Use Pest for backend testing.

Testing areas:

- CV extraction.
- Structured response validation.
- Skill normalization.
- Embedding generation.
- RAG retrieval.
- Job source adapters.
- Duplicate detection.
- Matching calculations.
- Critic validation.
- Subscription limits.
- Authorization and data isolation.

Create a manually evaluated dataset of CV/job-description pairs.

Measure:

- Precision.
- Recall.
- False positives.
- False negatives.
- Critic detection rate.
- Score consistency.
- AI cost per evaluated job.

AI prompt and model changes must be tested against the evaluation dataset.

## 14. Development Roadmap

### Phase 1 — Project Foundation

- [ ] Inspect existing Laravel installation.
- [ ] Confirm Laravel and PHP versions.
- [ ] Configure Vue 3 and Inertia.
- [ ] Configure database.
- [ ] Configure authentication.
- [ ] Establish project architecture.
- [ ] Create initial migrations.
- [ ] Configure testing environment.

### Phase 2 — Candidate Intelligence

- [ ] Master CV upload.
- [ ] Private document storage.
- [ ] CV extraction.
- [ ] Structured JSON validation.
- [ ] Candidate profile creation.
- [ ] Manual profile editing.
- [ ] Skill normalization.
- [ ] Knowledge chunk generation.
- [ ] Embedding generation.
- [ ] RAG retrieval.
- [ ] Candidate knowledge base tests.

### Phase 3 — Job Discovery

- [ ] Search configuration.
- [ ] Location resolver.
- [ ] Job source registry.
- [ ] First job source adapters.
- [ ] Job normalization.
- [ ] Job description analysis.
- [ ] Skill extraction.
- [ ] Duplicate detection.
- [ ] Job knowledge base.

### Phase 4 — Matching Intelligence

- [ ] Deterministic pre-filter.
- [ ] Candidate evidence retrieval.
- [ ] Matching Agent.
- [ ] Structured matching assessment.
- [ ] Critic Agent.
- [ ] Revision workflow.
- [ ] Deterministic scoring.
- [ ] Match explanations.
- [ ] Evaluation dataset.
- [ ] AI reliability tests.

### Phase 5 — SaaS User Experience

- [ ] Dashboard.
- [ ] Search configuration interface.
- [ ] Job results.
- [ ] Job details.
- [ ] Match explanations.
- [ ] Saved jobs.
- [ ] Application tracker.
- [ ] Search history.

### Phase 6 — Monetization

- [ ] Subscription plans.
- [ ] Stripe integration.
- [ ] Usage limits.
- [ ] AI cost monitoring.
- [ ] Billing management.

### Phase 7 — Advanced Features

- [ ] Tailored CV generation.
- [ ] Cover letter generation.
- [ ] Interview preparation.
- [ ] Career recommendations.
- [ ] Skill gap analysis.
- [ ] Feedback-based recommendations.
- [ ] Advanced multi-agent workflows.

## 15. Development Principles

1. Build incrementally.
2. Keep business logic independent of AI providers.
3. Use deterministic rules wherever possible.
4. Treat AI outputs as untrusted until validated.
5. Preserve source evidence for extracted claims.
6. Make matching explainable.
7. Prioritize security and user data isolation.
8. Avoid unnecessary infrastructure complexity.
9. Test AI outputs against real examples.
10. Keep documentation and roadmap updated.

## 16. Current Project Status

**Current stage:** Initial planning.

**Next milestone:** Inspect the existing Laravel installation and establish the project foundation.

The first functional objective is:

Master CV upload → AI extraction → Structured Candidate Profile → Manual Review → Candidate Knowledge Base.

Job source integrations and job matching will follow once candidate intelligence is reliable.

## 17. Architecture Decisions to Confirm

- [ ] Exact Laravel and PHP versions.
- [ ] Vue/Inertia starter kit configuration.
- [ ] MySQL database configuration.
- [ ] AI provider and embedding model selection.
- [ ] Vector storage strategy.
- [ ] First target country and job source integrations.
- [ ] Subscription limits and pricing.
- [ ] Deployment and storage infrastructure.

---

**Project philosophy**

SkillMatch AI should help people recognize professional opportunities they might otherwise overlook.

A job title should never define the full extent of someone's capabilities. The platform should identify relevant experience, transferable skills and realistic opportunities, while remaining transparent about missing requirements and uncertainty.