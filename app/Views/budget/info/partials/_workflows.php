<div class="row g-3">
    <!-- Illustration 1: 5-Phase Annual Budget Lifecycle -->
    <div class="col-12">
        <div class="card border shadow-none">
            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                <span class="fw-semibold small text-dark">Illustration 1: 5-Phase Annual Budget Lifecycle (RA 7160 State Machine)</span>
                <span class="badge bg-primary-subtle text-primary">LifecycleWorkflowService</span>
            </div>
            <div class="card-body p-3">
                <div class="overflow-auto">
                    <svg viewBox="0 0 980 170" class="w-100" style="min-width: 720px; max-height: 185px;" role="img" aria-label="5-Phase Annual Budget Lifecycle Diagram">
                        <defs>
                            <marker id="arrowBlue" markerWidth="8" markerHeight="8" refX="6" refY="3" orient="auto">
                                <path d="M0,0 L0,6 L7,3 z" fill="#3b7ddd" />
                            </marker>
                        </defs>
                        <!-- Phase 1 -->
                        <rect x="10" y="25" width="165" height="96" rx="10" fill="#eef4ff" stroke="#3b7ddd" stroke-width="1.5" />
                        <text x="92" y="48" text-anchor="middle" font-size="12" font-weight="700" fill="#1e3a8a">1. Preparation</text>
                        <text x="92" y="67" text-anchor="middle" font-size="10" fill="#334155">LBP 1–7, MFOs, Plantilla</text>
                        <text x="92" y="83" text-anchor="middle" font-size="10" fill="#334155">9 Caps &amp; LFC Eval</text>
                        <rect x="30" y="94" width="125" height="18" rx="4" fill="#3b7ddd" />
                        <text x="92" y="106" text-anchor="middle" font-size="9" font-weight="600" fill="#ffffff">Oct 16 SB Deadline</text>

                        <line x1="175" y1="73" x2="205" y2="73" stroke="#3b7ddd" stroke-width="2" marker-end="url(#arrowBlue)" />

                        <!-- Phase 2 -->
                        <rect x="208" y="25" width="165" height="96" rx="10" fill="#fffbeb" stroke="#d97706" stroke-width="1.5" />
                        <text x="290" y="48" text-anchor="middle" font-size="12" font-weight="700" fill="#92400e">2. Authorization</text>
                        <text x="290" y="67" text-anchor="middle" font-size="10" fill="#334155">SB Deliberation (Sec. 326)</text>
                        <text x="290" y="83" text-anchor="middle" font-size="10" fill="#334155">Enact Appropriation Ord.</text>
                        <rect x="228" y="94" width="125" height="18" rx="4" fill="#d97706" />
                        <text x="290" y="106" text-anchor="middle" font-size="9" font-weight="600" fill="#ffffff">3-Day SP Transmittal</text>

                        <line x1="373" y1="73" x2="403" y2="73" stroke="#3b7ddd" stroke-width="2" marker-end="url(#arrowBlue)" />

                        <!-- Phase 3 -->
                        <rect x="406" y="25" width="165" height="96" rx="10" fill="#ecfeff" stroke="#0891b2" stroke-width="1.5" />
                        <text x="488" y="48" text-anchor="middle" font-size="12" font-weight="700" fill="#155e75">3. SP Review</text>
                        <text x="488" y="67" text-anchor="middle" font-size="10" fill="#334155">Operative / Disallowed</text>
                        <text x="488" y="83" text-anchor="middle" font-size="10" fill="#334155">Auto-Freeze Disallowed</text>
                        <rect x="426" y="94" width="125" height="18" rx="4" fill="#0891b2" />
                        <text x="488" y="106" text-anchor="middle" font-size="9" font-weight="600" fill="#ffffff">90-Day Review Clock</text>

                        <line x1="571" y1="73" x2="601" y2="73" stroke="#3b7ddd" stroke-width="2" marker-end="url(#arrowBlue)" />

                        <!-- Phase 4 -->
                        <rect x="604" y="25" width="165" height="96" rx="10" fill="#ecfdf5" stroke="#059669" stroke-width="1.5" />
                        <text x="686" y="48" text-anchor="middle" font-size="12" font-weight="700" fill="#065f46">4. Execution</text>
                        <text x="686" y="67" text-anchor="middle" font-size="10" fill="#334155">ARO Release &amp; Sec. 336</text>
                        <text x="686" y="83" text-anchor="middle" font-size="10" fill="#334155">CAFOA &amp; DV Liquidation</text>
                        <rect x="624" y="94" width="125" height="18" rx="4" fill="#059669" />
                        <text x="686" y="106" text-anchor="middle" font-size="9" font-weight="600" fill="#ffffff">Box A → B → C Gate</text>

                        <line x1="769" y1="73" x2="799" y2="73" stroke="#3b7ddd" stroke-width="2" marker-end="url(#arrowBlue)" />

                        <!-- Phase 5 -->
                        <rect x="802" y="25" width="165" height="96" rx="10" fill="#f1f5f9" stroke="#475569" stroke-width="1.5" />
                        <text x="884" y="48" text-anchor="middle" font-size="12" font-weight="700" fill="#0f172a">5. Accountability</text>
                        <text x="884" y="67" text-anchor="middle" font-size="10" fill="#334155">SAAODB Reconciliation</text>
                        <text x="884" y="83" text-anchor="middle" font-size="10" fill="#334155">PDF / Excel Exports</text>
                        <rect x="822" y="94" width="125" height="18" rx="4" fill="#334155" />
                        <text x="884" y="106" text-anchor="middle" font-size="9" font-weight="600" fill="#ffffff">FY Close &amp; Lock</text>

                        <text x="490" y="150" text-anchor="middle" font-size="10" fill="#64748b">Every stage transition is logged in budget_audit_logs and enforces role-based stage locks via BudgetPolicyService.</text>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Illustration 2: CAFOA 3-Box Certification & DV Liquidation -->
    <div class="col-12 col-xl-6">
        <div class="card border shadow-none h-100">
            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                <span class="fw-semibold small text-dark">Illustration 2: CAFOA 3-Box Segregation &amp; DV Liquidation</span>
                <span class="badge bg-success-subtle text-success">ObligationExecutionService</span>
            </div>
            <div class="card-body p-3">
                <svg viewBox="0 0 470 250" class="w-100" role="img" aria-label="CAFOA 3-Box Certification Workflow">
                    <defs>
                        <marker id="arrowGreen" markerWidth="8" markerHeight="8" refX="6" refY="3" orient="auto">
                            <path d="M0,0 L0,6 L7,3 z" fill="#059669" />
                        </marker>
                    </defs>
                    <!-- Step 1 -->
                    <rect x="15" y="15" width="130" height="58" rx="8" fill="#f8fafc" stroke="#64748b" stroke-width="1.5" />
                    <text x="80" y="37" text-anchor="middle" font-size="11" font-weight="700" fill="#1e293b">1. Draft &amp; Box A</text>
                    <text x="80" y="53" text-anchor="middle" font-size="9.5" fill="#475569">Dept Head / Mayor</text>
                    <text x="80" y="66" text-anchor="middle" font-size="9" fill="#64748b">Request Necessity</text>

                    <line x1="145" y1="44" x2="170" y2="44" stroke="#059669" stroke-width="2" marker-end="url(#arrowGreen)" />

                    <!-- Step 2 -->
                    <rect x="173" y="15" width="135" height="58" rx="8" fill="#eef4ff" stroke="#3b7ddd" stroke-width="1.5" />
                    <text x="240" y="37" text-anchor="middle" font-size="11" font-weight="700" fill="#1e3a8a">2. Box B Certify</text>
                    <text x="240" y="53" text-anchor="middle" font-size="9.5" fill="#334155">Budget Officer Only</text>
                    <text x="240" y="66" text-anchor="middle" font-size="9" fill="#3b7ddd">Assigns CAFOA No.</text>

                    <line x1="308" y1="44" x2="333" y2="44" stroke="#059669" stroke-width="2" marker-end="url(#arrowGreen)" />

                    <!-- Step 3 -->
                    <rect x="336" y="15" width="120" height="58" rx="8" fill="#ecfdf5" stroke="#059669" stroke-width="1.5" />
                    <text x="396" y="37" text-anchor="middle" font-size="11" font-weight="700" fill="#065f46">3. Box C Verify</text>
                    <text x="396" y="53" text-anchor="middle" font-size="9.5" fill="#334155">Accountant Only</text>
                    <text x="396" y="66" text-anchor="middle" font-size="9" fill="#059669">Obligated in Ledger</text>

                    <!-- Down arrow to DV -->
                    <line x1="396" y1="73" x2="396" y2="112" stroke="#059669" stroke-width="2" marker-end="url(#arrowGreen)" />

                    <!-- Step 4 -->
                    <rect x="173" y="115" width="283" height="60" rx="8" fill="#fffbeb" stroke="#d97706" stroke-width="1.5" />
                    <text x="314" y="137" text-anchor="middle" font-size="11" font-weight="700" fill="#92400e">4. Disbursement Voucher (DV) Liquidation</text>
                    <text x="314" y="153" text-anchor="middle" font-size="9.5" fill="#475569">Partial DV → Status: Partially_Disbursed</text>
                    <text x="314" y="166" text-anchor="middle" font-size="9.5" fill="#475569">Final DV (Savings) → Auto-Deobligates Unused Balance</text>

                    <!-- Numbering Callout -->
                    <rect x="15" y="192" width="441" height="44" rx="6" fill="#f1f5f9" stroke="#cbd5e1" />
                    <text x="235" y="211" text-anchor="middle" font-size="10" font-weight="700" fill="#0f172a">Atomic CAFOA Format: [FUND]-[EXPENSE_CLASS]-[YYYY]-[MM]-[SERIES]</text>
                    <text x="235" y="226" text-anchor="middle" font-size="9.5" fill="#475569">Example: 100-MOOE-2026-03-0001 (Row-locked via CafoaNumberingService)</text>
                </svg>
            </div>
        </div>
    </div>

    <!-- Illustration 3: Dual-Axis Validation & Statutory Cap Gate -->
    <div class="col-12 col-xl-6">
        <div class="card border shadow-none h-100">
            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                <span class="fw-semibold small text-dark">Illustration 3: Dual-Axis AIP-UACS &amp; Cap Gate</span>
                <span class="badge bg-danger-subtle text-danger">Validation Gatekeepers</span>
            </div>
            <div class="card-body p-3">
                <svg viewBox="0 0 470 250" class="w-100" role="img" aria-label="Dual-Axis AIP-UACS and Statutory Cap Validation">
                    <defs>
                        <marker id="arrowDark" markerWidth="8" markerHeight="8" refX="6" refY="3" orient="auto">
                            <path d="M0,0 L0,6 L7,3 z" fill="#475569" />
                        </marker>
                    </defs>
                    <!-- Input -->
                    <rect x="15" y="20" width="125" height="140" rx="8" fill="#eef4ff" stroke="#3b7ddd" stroke-width="1.5" />
                    <text x="77" y="44" text-anchor="middle" font-size="11" font-weight="700" fill="#1e3a8a">Proposal Input</text>
                    <text x="77" y="68" text-anchor="middle" font-size="9.5" fill="#334155">• Linked AIP Code</text>
                    <text x="77" y="88" text-anchor="middle" font-size="9.5" fill="#334155">• MFO Target (LBP 4)</text>
                    <text x="77" y="108" text-anchor="middle" font-size="9.5" fill="#334155">• UACS Object Code</text>
                    <text x="77" y="128" text-anchor="middle" font-size="9.5" fill="#334155">• Unit Cost &amp; Qty</text>
                    <text x="77" y="148" text-anchor="middle" font-size="9.5" fill="#334155">• SPA / Fund Tag</text>

                    <line x1="140" y1="90" x2="170" y2="90" stroke="#475569" stroke-width="2" marker-end="url(#arrowDark)" />

                    <!-- Gate 1 -->
                    <rect x="173" y="15" width="135" height="68" rx="8" fill="#fef2f2" stroke="#dc2626" stroke-width="1.5" />
                    <text x="240" y="36" text-anchor="middle" font-size="10.5" font-weight="700" fill="#991b1b">AipUacsValidation</text>
                    <text x="240" y="52" text-anchor="middle" font-size="9" fill="#334155">Sec. 305(i) AIP Ceiling</text>
                    <text x="240" y="65" text-anchor="middle" font-size="9" fill="#334155">₱50k CO &amp; Zero-Orphan</text>

                    <!-- Gate 2 -->
                    <rect x="173" y="97" width="135" height="68" rx="8" fill="#fffbeb" stroke="#d97706" stroke-width="1.5" />
                    <text x="240" y="118" text-anchor="middle" font-size="10.5" font-weight="700" fill="#92400e">CapValidationService</text>
                    <text x="240" y="134" text-anchor="middle" font-size="9" fill="#334155">PS 45%/55% (excl. Waived)</text>
                    <text x="240" y="147" text-anchor="middle" font-size="9" fill="#334155">20% DF, 5% LDRRMF, GAD</text>

                    <line x1="308" y1="49" x2="338" y2="80" stroke="#475569" stroke-width="2" marker-end="url(#arrowDark)" />
                    <line x1="308" y1="131" x2="338" y2="100" stroke="#475569" stroke-width="2" marker-end="url(#arrowDark)" />

                    <!-- Output -->
                    <rect x="341" y="45" width="115" height="90" rx="8" fill="#ecfdf5" stroke="#059669" stroke-width="1.5" />
                    <text x="398" y="72" text-anchor="middle" font-size="11" font-weight="700" fill="#065f46">Compliant LEP</text>
                    <text x="398" y="92" text-anchor="middle" font-size="9.5" fill="#334155">Cleared for</text>
                    <text x="398" y="107" text-anchor="middle" font-size="9.5" fill="#334155">SB Transmittal</text>
                    <text x="398" y="122" text-anchor="middle" font-size="9.5" fill="#334155">&amp; LBP 1–7 PDF</text>

                    <rect x="15" y="192" width="441" height="44" rx="6" fill="#f1f5f9" stroke="#cbd5e1" />
                    <text x="235" y="211" text-anchor="middle" font-size="10" font-weight="700" fill="#0f172a">Any Blocker Prevents Phase Advancement</text>
                    <text x="235" y="226" text-anchor="middle" font-size="9.5" fill="#475569">Check the Executive Dashboard Statutory Gauges to inspect exact formulas &amp; deficits.</text>
                </svg>
            </div>
        </div>
    </div>
</div>
