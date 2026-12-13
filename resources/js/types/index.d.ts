export type UserRole = 'mahasiswa' | 'dosen' | 'kaprodi';

export interface User {
    id: number;
    sso_sub: string | null;
    name: string;
    email: string;
    role: UserRole;
    nim: string | null;
    nip: string | null;
    angkatan: number | null;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
    warning?: string | null;
}

export interface StudentSummary {
    name: string;
    nim: string;
    initials: string;
    roleLabel: string;
    faculty: string;
    studyProgram: string;
}

export interface SemproRegistrationData {
    title: string;
    researchField?: string;
    thesisTrack?: string;
    submittedAt: string;
    proposalFileName: string;
    proposalFileSize: string;
    turnitinFileName: string;
    turnitinFileSize: string;
    siasFileName: string;
    siasFileSize: string;
    katingResumeFileName?: string;
    katingResumeFileSize?: string;
}

export interface SemproStatusStep {
    number: number;
    label: string;
    statusLabel: string;
    completed: boolean;
}

export interface SemproExaminerInfo {
    order: number;
    name: string;
    notes: string[];
}

export interface SemproDownloadItem {
    sectionTitle: string;
    fileName: string;
    subtitle: string;
    downloadUrl: string;
}

export interface SemproStatusData {
    steps: SemproStatusStep[];
    resultLabel: string;
    isPassed: boolean;
    isEvaluated?: boolean;
    requiresRevision?: boolean;
    isFailed?: boolean;
    averageScore: string;
    registrationStatus?: string;
    hasSupervisors?: boolean;
    supervisors?: string[];
    supervisorSkNumber?: string | null;
    schedule?: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
    };
    assignedExaminers?: Array<{
        order: number;
        name: string;
    }>;
    examiners: SemproExaminerInfo[];
    downloads: SemproDownloadItem[];
}

export interface SemproRevisionData {
    fileName: string;
    fileSize: string;
    submittedAt: string;
}

export interface GuidanceSessionItem {
    id: string;
    supervisorSlot: 1 | 2;
    supervisorName: string;
    sessionDate: string;
    topic: string;
    notes: string;
    status: string;
}

export interface GuidanceSupervisorOption {
    slot: 1 | 2;
    label: string;
    name: string;
}

export interface GuidanceSummary {
    p1Count: number;
    p2Count: number;
    requiredCount: number;
    isRequirementMet: boolean;
    supervisors: GuidanceSupervisorOption[];
    sessions: GuidanceSessionItem[];
}

export interface KelayakanRegistrationData {
    title: string;
    submittedAt: string;
    draftFileName: string;
    draftFileSize: string;
    turnitinFileName: string;
    turnitinFileSize: string;
    guidanceCardFileName: string;
    guidanceCardFileSize: string;
    transcriptFileName: string;
    transcriptFileSize: string;
}

export interface KelayakanRevisionData {
    fileName: string;
    fileSize: string;
    submittedAt: string;
}

export interface KelayakanRequirementItem {
    label: string;
    met: boolean;
}

export interface KelayakanStep {
    number: number;
    label: string;
    statusLabel: string;
    state: 'completed' | 'current' | 'pending';
}

export interface KelayakanExaminerNote {
    order: number;
    name: string;
    tataTulis: string;
    penguasaanKonsep: string;
    substansiPenelitian: string;
}

export interface KelayakanStatusData {
    steps: KelayakanStep[];
    finalScore: string;
    conclusionLabel: string;
    conclusionTone: 'passed' | 'revision' | 'failed';
    requiresRevision?: boolean;
    canReapply: boolean;
    schedule: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
        mode: string;
    };
    supervisors: string[];
    examiners: KelayakanExaminerNote[];
    downloads: Array<{
        sectionTitle: string;
        fileName: string;
        subtitle: string;
        downloadUrl: string;
    }>;
}

export interface SidangAkhirRegistrationData {
    title: string;
    submittedAt: string;
    draftFileName: string;
    draftFileSize: string;
    turnitinFileName: string;
    turnitinFileSize: string;
    siasScreenshotFileName?: string;
    siasScreenshotFileSize?: string;
    akmawaDocFileName?: string;
    akmawaDocFileSize?: string;
    revisionFormFileName?: string;
    revisionFormFileSize?: string;
    ptesolFileName: string;
    ptesolFileSize: string;
    competencyFileName: string;
    competencyFileSize: string;
}

export interface SidangAkhirRevisionData {
    fileName: string;
    fileSize: string;
    submittedAt: string;
}

export interface SidangAkhirRequirementItem {
    label: string;
    met: boolean;
}

export interface SidangAkhirStep {
    number: number;
    label: string;
    statusLabel: string;
    state: 'completed' | 'current' | 'pending';
}

export interface SidangAkhirConfirmationItem {
    roleLabel: string;
    status: 'done' | 'waiting';
    statusLabel: string;
}

export interface SidangAkhirExaminerNote {
    order: number;
    name: string;
    tataTulis: string;
    penguasaanKonsep: string;
    substansiPenelitian: string;
}

export interface SidangAkhirStatusData {
    steps: SidangAkhirStep[];
    finalScore: string;
    gradeLetter: string;
    conclusionLabel: string;
    conclusionTone: 'passed' | 'revision' | 'failed';
    requiresRevision?: boolean;
    canReapply: boolean;
    revisionBadge: string;
    revisionSubmitted: boolean;
    schedule: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
    };
    supervisors: string[];
    confirmations: SidangAkhirConfirmationItem[];
    examiners: SidangAkhirExaminerNote[];
    downloads: Array<{
        sectionTitle: string;
        fileName: string;
        subtitle: string;
        downloadUrl: string;
    }>;
}

export interface YudisiumRegistrationData {
    submittedAt: string;
    gitRepoUrl: string;
    sourceCodeZipFileName?: string | null;
    sourceCodeZipFileSize?: string | null;
    finalThesisFileName: string;
    finalThesisFileSize: string;
    turnitinFileName?: string;
    turnitinFileSize?: string;
    repositoryReceiptFileName: string;
    repositoryReceiptFileSize: string;
    revisionFormFileName?: string;
    revisionFormFileSize?: string;
    ieeeArticleFileName?: string;
    ieeeArticleFileSize?: string;
    articleSubmitProofFileName?: string;
    articleSubmitProofFileSize?: string;
    linkedinScreenshotFileName?: string;
    linkedinScreenshotFileSize?: string;
    libraryHandoverPhotoFileName?: string;
    libraryHandoverPhotoFileSize?: string;
    alumniDonationProofFileName?: string;
    alumniDonationProofFileSize?: string;
    libraryClearanceFileName?: string;
    libraryClearanceFileSize?: string;
    diplomaBirthCertFileName?: string;
    diplomaBirthCertFileSize?: string;
    graduationPhotoFileName?: string;
    graduationPhotoFileSize?: string;
    financeClearanceFileName?: string;
    financeClearanceFileSize?: string;
    ptesolScreenshotFileName?: string;
    ptesolScreenshotFileSize?: string;
}

export interface YudisiumRequirementItem {
    label: string;
    met: boolean;
}

export interface YudisiumBoardMember {
    role: string;
    name: string;
    nip: string;
    statusLabel: string;
}

export interface YudisiumStep {
    number: number;
    label: string;
    statusLabel: string;
    completed: boolean;
}

export interface YudisiumOfficialDocument {
    key: string;
    title: string;
    badgeLabel: string;
    badgeTone: 'primary' | 'warning';
    description: string;
    meta: string;
    available: boolean;
    buttonLabel: string;
    downloadUrl: string | null;
}

export interface YudisiumStatusData {
    steps: YudisiumStep[];
    status?: 'pending_check' | 'scheduled' | 'approved';
    graduationStatus: string;
    predicateLabel: string;
    yudisiumWave: string;
    gpa: string;
    gpaNote: string;
    totalCredits: string;
    creditsNote: string;
    registrationNumber: string;
    submittedAt: string;
    studyDuration: string;
    skNumber: string;
    yudisiumSchedule: {
        status: 'pending_check' | 'scheduled' | 'approved';
        dateLabel: string;
        statusLabel: string;
        plannedPredicate: string;
        note: string;
    };
}

export type ResumeVerificationStatus = 'none' | 'pending' | 'approved' | 'rejected';

export interface DefenseScheduleItem {
    id: number;
    nim: string;
    studentName: string;
    timeSlot: string;
    roomName: string;
    thesisTitle: string;
    supervisors: string[];
    supervisorSkNumber?: string | null;
    examiners: string[];
    isMine?: boolean;
    isUpdated?: boolean;
    resumeDeadlinePassed?: boolean;
    resumeStatus?: ResumeVerificationStatus;
}

export interface DefenseScheduleGroup {
    dateLabel: string;
    sessionCountLabel: string;
    sessions: DefenseScheduleItem[];
}

export interface AttendanceResumeItem {
    id: string;
    defenseSessionId: number;
    defenseLabel: string;
    fileName: string;
    fileSizeLabel: string;
    uploadedAt: string;
    status: 'pending' | 'approved' | 'rejected';
    reviewerNote?: string | null;
}

export interface ResumeProgressSummary {
    approvedCount: number;
    pendingCount: number;
    requiredCount: number;
    isRequirementMet: boolean;
    items: AttendanceResumeItem[];
}

export type ThesisStageStatus = 'locked' | 'available' | 'in_progress' | 'passed' | 'completed';

export type StageSlug = 'sempro' | 'kelayakan' | 'sidang-akhir' | 'yudisium';

export interface ThesisStageCard {
    orderLabel: string;
    title: string;
    slug: StageSlug;
    status: ThesisStageStatus;
    statusMessage: string;
    href: string | null;
}

export type SharedPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User | null;
    };
    flash: FlashMessages;
    stageAccess?: Record<StageSlug, boolean> & { bimbingan?: boolean };
};

export interface LecturerSummary {
    name: string;
    firstName: string;
    nip: string;
    initials: string;
    roleLabel: string;
    studyProgram: string;
}

export interface DosenDashboardStats {
    activeGuidanceCount: number;
    pendingEvaluationsCount: number;
    pendingRevisionsCount: number;
    pendingGuidanceLogsCount: number;
}

export interface DosenDonutSegment {
    label: string;
    count: number;
    color: string;
    badgeClass: string;
}

export interface DosenExamStageLink {
    key: 'sempro' | 'kelayakan' | 'sidang-akhir';
    label: string;
    href: string;
    total: number;
    pendingCount: number;
    revisionCount: number;
    completedCount: number;
}

export interface DosenGuidanceQuickLink {
    nim: string;
    studentName: string;
    approvedCount: number;
    requiredSessions: number;
    pendingCount: number;
    hasEvaluation: boolean;
    href: string;
}

export interface DosenBerandaCharts {
    bimbingan: {
        totalStudents: number;
        pendingLogsCount: number;
        students: DosenGuidanceQuickLink[];
        segments: DosenDonutSegment[];
    };
    pengujian: {
        totalAssignments: number;
        stageBreakdown: {
            sempro: number;
            kelayakan: number;
            sidangAkhir: number;
        };
        stages: DosenExamStageLink[];
        segments: DosenDonutSegment[];
    };
}

export interface DosenUpcomingDefense {
    id: string;
    stage: 'Seminar Proposal' | 'Sidang Kelayakan' | 'Sidang Akhir';
    studentName: string;
    nim: string;
    thesisTitle: string;
    dateLabel: string;
    timeSlot: string;
    roomName: string;
    roleInDefense: string;
    status: 'pending' | 'awaiting_revision' | 'completed';
    href: string;
}

export interface DosenPendingAction {
    id: string;
    category: 'Logbook Bimbingan' | 'Seminar Proposal' | 'Sidang Kelayakan' | 'Sidang Akhir';
    studentName: string;
    nim: string;
    actionLabel: string;
    summary: string;
    href: string;
}

export type DosenBimbinganSessionStatus = 'pending' | 'approved' | 'revision';

export interface DosenBimbinganSession {
    sessionNumber: number;
    sessionDate: string;
    studentMaterial: string;
    lecturerNote: string;
    status: DosenBimbinganSessionStatus;
}

export interface DosenD04Evaluation {
    disciplineScore: number;
    methodologyScore: number;
    productQualityScore: number;
    finalScore: number;
    weightedContribution: number;
    note: string;
    submittedAt: string;
}

export interface DosenBimbinganStageRevision {
    stage: 'sempro' | 'kelayakan' | 'sidang-akhir';
    stageLabel: string;
    fileName: string;
    fileSize: string;
    uploadedAt: string;
    studentNote: string;
    status: 'pending' | 'approved' | 'rejected';
    myStatus?: 'pending' | 'approved' | 'rejected';
    approvedCount?: number;
    totalRequired?: number;
    supervisorFeedback: string;
    reviewUrl: string;
    downloadUrl: string;
}

export interface DosenBimbinganStudent {
    nim: string;
    studentName: string;
    studyProgram: string;
    supervisorRole: string;
    coSupervisorInfo: string;
    skNumber: string;
    defenseDeadline: string;
    thesisTitle: string;
    researchField: string;
    requiredSessions: number;
    approvedCount: number;
    pendingCount: number;
    guidanceCardFileName: string;
    guidanceCardFileSize: string;
    sessions: DosenBimbinganSession[];
    d04Evaluation: DosenD04Evaluation | null;
    kelayakanRevision?: {
        fileName: string;
        fileSize: string;
        uploadedAt: string;
        studentNote: string;
        status: 'pending' | 'approved' | 'rejected';
        myStatus?: 'pending' | 'approved' | 'rejected';
        approvedCount?: number;
        totalRequired?: number;
        supervisorFeedback: string;
    } | null;
    stageRevisions?: DosenBimbinganStageRevision[];
    officialLetter?: DosenOfficialLetterRef | null;
}

export interface DosenOfficialLetterRef {
    id: string;
    letterNumber: string;
    periodLabel: string;
    publishedAt: string;
    viewUrl: string;
    downloadUrl: string;
}

export interface StaffSummary {
    name: string;
    nip: string;
    roleLabel: string;
    initials: string;
}

export type OfficialLetterType = 'sk_pembimbing' | 'st_sempro' | 'st_kelayakan' | 'st_sidang_akhir';

export type OfficialLetterStatus = 'draft_generated' | 'awaiting_kaprodi' | 'published';

export interface OfficialLetterCandidate {
    candidateId: string;
    thesisProjectId: number | null;
    sidangRegistrationId: number | null;
    nim: string;
    studentName: string;
    title: string;
    lecturers: string[];
    supervisor1: string;
    supervisor2: string;
    examiners: string[];
    scheduleLabel: string;
}

export interface OfficialLetterRecord {
    id: string;
    letterType: OfficialLetterType;
    letterTypeLabel: string;
    letterNumber: string;
    periodLabel: string;
    eventDateLabel: string;
    status: OfficialLetterStatus;
    statusLabel: string;
    studentCount: number;
    items: OfficialLetterCandidate[];
    signedFileName: string | null;
    signedFileSize: string | null;
    createdByName: string;
    uploadedAt: string | null;
    publishedAt: string | null;
    draftDownloadUrl: string;
    scanViewUrl: string | null;
    scanDownloadUrl: string | null;
}

export type DosenEvaluationStageStatus = 'pending' | 'awaiting_revision' | 'completed';

export interface DosenRevisionSubmission {
    fileName: string;
    fileSize: string;
    uploadedAt: string;
    studentNote: string;
    verificationStatus: 'pending' | 'approved' | 'rejected';
    myVerificationStatus?: 'pending' | 'approved' | 'rejected';
    lecturerFeedback: string;
    supervisorGateLocked?: boolean;
    supervisorStatus?: 'pending' | 'approved' | 'rejected';
    supervisorApprovedCount?: number;
    supervisorRequiredCount?: number;
    examinerApprovedCount?: number;
    examinerRequiredCount?: number;
}

export interface DosenBoardMemberStatus {
    order: number;
    name: string;
    roleLabel: string;
    statusLabel: string;
    isCurrentUser?: boolean;
}

export interface DosenSemproRubricScores {
    relevance: number | null;
    problemAnalysis: number | null;
    literatureGap: number | null;
    methodology: number | null;
    writingQuality: number | null;
}

export type SemproDecision = 'pass_no_revision' | 'pass_with_revision' | 'fail_reapply';

export interface DosenSemproAssignment {
    nim: string;
    studentName: string;
    studyProgram: string;
    thesisTitle: string;
    researchField: string;
    status: DosenEvaluationStageStatus;
    schedule?: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
    };
    proposalFileName: string;
    proposalFileSize: string;
    turnitinFileName: string;
    turnitinFileSize: string;
    examiners: DosenBoardMemberStatus[];
    scores: DosenSemproRubricScores;
    finalScore: number;
    note: string;
    decision: SemproDecision | null;
    submittedAt: string | null;
    revision: DosenRevisionSubmission | null;
    officialLetter?: DosenOfficialLetterRef | null;
}

export interface DosenKelayakanRubricScores {
    tataTulis: number | null;
    penguasaanKonsep: number | null;
    substansiPenelitian: number | null;
}

export interface DosenKelayakanNotes {
    tataTulis: string;
    penguasaanKonsep: string;
    substansiPenelitian: string;
}

export type KelayakanDecision =
    | 'layak_tanpa_perbaikan'
    | 'layak_perbaikan_minor'
    | 'layak_perbaikan_mayor'
    | 'tidak_layak';

export interface DosenKelayakanAssignment {
    nim: string;
    studentName: string;
    studyProgram: string;
    thesisTitle: string;
    researchField: string;
    status: DosenEvaluationStageStatus;
    schedule: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
    };
    files: {
        draftName: string;
        draftSize: string;
        turnitinName: string;
        turnitinSize: string;
        guidanceCardName: string;
        guidanceCardSize: string;
        transcriptName: string;
        transcriptSize: string;
    };
    supervisors: DosenBoardMemberStatus[];
    examiners: DosenBoardMemberStatus[];
    scores: DosenKelayakanRubricScores;
    finalScore: number;
    notes: DosenKelayakanNotes;
    decision: KelayakanDecision | null;
    submittedAt: string | null;
    revision: DosenRevisionSubmission | null;
    officialLetter?: DosenOfficialLetterRef | null;
}

export interface DosenSidangAkhirRubricScores {
    perbaikanIsi: number | null;
    penyajian: number | null;
    mempertahankan: number | null;
    etikaBahasa: number | null;
}

export interface DosenSidangAkhirNotes {
    tataTulis: string;
    penguasaanKonsep: string;
    substansiPenelitian: string;
}

export type SidangAkhirDecision =
    | 'lulus_tanpa_perbaikan'
    | 'lulus_dengan_perbaikan'
    | 'tidak_lulus';

export interface DosenSidangAkhirAssignment {
    nim: string;
    studentName: string;
    studyProgram: string;
    thesisTitle: string;
    researchField: string;
    status: DosenEvaluationStageStatus;
    schedule: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
    };
    files: {
        thesisName: string;
        thesisSize: string;
        turnitinName: string;
        turnitinSize: string;
        ptesolName: string;
        ptesolSize: string;
        competencyName: string;
        competencySize: string;
    };
    supervisors: DosenBoardMemberStatus[];
    examiners: DosenBoardMemberStatus[];
    supervisorScoreAverage: number;
    scores: DosenSidangAkhirRubricScores;
    examinerScoreAverage: number;
    integratedFinalScore: number;
    gradeLetter: string;
    notes: DosenSidangAkhirNotes;
    decision: SidangAkhirDecision | null;
    submittedAt: string | null;
    revision: DosenRevisionSubmission | null;
    officialLetter?: DosenOfficialLetterRef | null;
}

export interface KaprodiSummary {
    name: string;
    firstName: string;
    nip: string;
    initials: string;
    roleLabel: string;
    studyProgram: string;
}

export type KaprodiStageKey = 'sempro' | 'kelayakan' | 'sidang-akhir';

export type KaprodiPlottingStatus =
    | 'pending_verification'
    | 'revision_needed'
    | 'ready_plotting'
    | 'plotted'
    | 'scheduled'
    | 'awaiting_revision'
    | 'completed'
    | 'failed';

export interface KaprodiLecturerLoad {
    name: string;
    nip: string;
    expertise: string;
    examinerCount: number;
    supervisorCount: number;
}

export interface KaprodiPlottingItem {
    id: string;
    stage: KaprodiStageKey;
    stageLabel: string;
    nim: string;
    studentName: string;
    angkatan: number;
    thesisTitle: string;
    thesisTrack: 'Jalur Skripsi' | 'Jalur Artikel' | 'Jalur TTG';
    submittedAt: string;
    status: KaprodiPlottingStatus;
    verificationNote: string;
    documents: Array<{
        docKey?: string;
        label: string;
        info: string;
        viewUrl?: string;
        downloadUrl?: string;
    }>;
    supervisors: string[];
    supervisorSkNumber?: string | null;
    examiners: string[];
    hasEvaluations?: boolean;
    scheduleId: string | null;
}

export interface KaprodiScheduleItem {
    id: string;
    itemId: string;
    stage: KaprodiStageKey;
    stageLabel: string;
    durationLabel: string;
    nim: string;
    studentName: string;
    thesisTitle: string;
    dateLabel: string;
    timeSlot: string;
    roomName: string;
    supervisors: string[];
    supervisorSkNumber?: string | null;
    examiners: string[];
    isPublished: boolean;
}

export type KaprodiYudisiumStatus = 'pending_check' | 'ready_approval' | 'scheduled' | 'approved';

export interface KaprodiYudisiumItem {
    nim: string;
    studentName: string;
    angkatan: number;
    thesisTitle: string;
    gpa: string;
    totalCredits: number;
    hasGradeE: boolean;
    transcriptVerified: boolean;
    gitRepoUrl: string;
    submittedAt: string;
    status: KaprodiYudisiumStatus;
    predicate: string | null;
    yudisiumDate: string | null;
    yudisiumDateIso?: string | null;
    skNumber: string | null;
    documents: Array<{
        docKey?: string;
        label: string;
        status: string;
        viewUrl?: string;
        downloadUrl?: string;
    }>;
}

export interface KaprodiDashboardStageLink {
    key: KaprodiStageKey;
    label: string;
    href: string;
    total: number;
    pendingVerificationCount: number;
    readyPlottingCount: number;
}

export interface KaprodiDashboardCharts {
    plotting: {
        totalSubmissions: number;
        segments: DosenDonutSegment[];
        stages: KaprodiDashboardStageLink[];
    };
    lecturerLoads: KaprodiLecturerLoad[];
    maxLoadCount: number;
}

export interface KaprodiPendingApproval {
    id: string;
    category: string;
    studentName: string;
    nim: string;
    summary: string;
    actionLabel: string;
    href: string;
}

export interface LegacyArchiveFileInfo {
    fileName: string;
    fileSizeLabel: string;
    uploadedAt: string;
    note?: string | null;
}

export interface LegacyArchiveInfo {
    isBypassed: boolean;
    stageLabel: string;
    note?: string | null;
    file: LegacyArchiveFileInfo | null;
    uploadUrl: string;
    downloadUrl: string;
}

export interface KaprodiManagedStudentArchive {
    stage: 'sempro' | 'kelayakan' | 'sidang-akhir';
    stageLabel: string;
    uploaded: boolean;
    fileName: string | null;
    fileSizeLabel: string | null;
    uploadedAt: string | null;
    note: string | null;
    downloadUrl: string | null;
}

export interface KaprodiManagedStudent {
    nim: string;
    name: string;
    email: string;
    angkatan: number | null;
    title: string;
    supervisor1: string;
    supervisor2: string;
    supervisorSkNumber: string;
    fastTrackStage: KaprodiStageKey | 'yudisium' | null;
    fastTrackNote: string;
    registeredStages: string[];
    archives: KaprodiManagedStudentArchive[];
}
