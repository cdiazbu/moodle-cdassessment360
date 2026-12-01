<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings.
 *
 * @package    mod_cdassessment360
 * @copyright  2026 CD Assessment 360 AI contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aiabstained'] = 'Insufficient evidence';
$string['aiaccept'] = 'Accept suggested level';
$string['aiconfirm'] = 'I checked that the rubric is fictional and contains no personal data.';
$string['aidisabled'] = 'AI proposals are disabled for this activity or site.';
$string['aidiscard'] = 'Discard proposal';
$string['aiedit'] = 'Save edited level';
$string['aienable'] = 'Enable AI rubric design and proposals with fictional material';
$string['aigenerate'] = 'Request AI proposal';
$string['aiinputlimit'] = 'Shorten the rubric before requesting a proposal.';
$string['aiinterrupted'] = 'No response was recorded within one hour.';
$string['aiinvalidresponse'] = 'The provider returned an invalid proposal or unverifiable evidence.';
$string['aiinvalidreview'] = 'Choose a valid decision and level for this criterion.';
$string['ailevel'] = 'Edited level';
$string['aipolicy'] = 'Accept the Moodle AI policy before requesting a proposal.';
$string['aiproposals'] = 'AI proposals';
$string['aiprovidererror'] = 'The provider could not complete the request.';
$string['aiquota'] = 'The hourly limit has been reached. Try again later.';
$string['aireview'] = 'Teacher decision';
$string['airubric'] = 'Rubric sent with this request';
$string['aiscope'] = 'Send only the fictional bridge observations below and the rubric to the site AI provider. Only the requesting teacher sees the proposals.';
$string['aiunavailable'] = 'Text generation is unavailable in this context.';
$string['aiusage'] = 'The designer sends the confirmed brief to the site provider. The bridge trial sends the fictional observations and rubric.';
$string['allocatefirst'] = 'Assign the first reviewers';
$string['alreadyclosed'] = 'This assessment is already closed for this version.';
$string['assignpeer'] = 'Assign peer review';
$string['backtoassessment'] = 'Back to the activity';
$string['busy'] = 'The activity is busy. Try again.';
$string['cdassessment360:addinstance'] = 'Add a CD Assessment 360 activity';
$string['cdassessment360:besubject'] = 'Be assessed as a student';
$string['cdassessment360:evaluate'] = 'Record and view teacher assessments';
$string['cdassessment360:managerubric'] = 'Publish rubric versions';
$string['cdassessment360:view'] = 'View the activity';
$string['choose'] = 'Choose a student';
$string['chooselevel'] = 'Choose a level';
$string['closeassessment'] = 'Close teacher assessment';
$string['closed'] = 'Assessment closed.';
$string['closedteacher'] = 'Teacher assessment awaiting publication';
$string['compareagreestudent'] = 'The available perspectives agree. Identify an example of this level in your work.';
$string['compareagreeteacher'] = 'The available perspectives agree. Ask which evidence supports this level.';
$string['compareaicase'] = 'Compare the fictional bridge proposal and teacher review';
$string['comparedescriptors'] = 'Level descriptors for {$a}';
$string['comparedifference'] = 'Absolute difference in levels';
$string['comparefeedback'] = 'Feedback';
$string['comparegapstudent'] = 'Gap of {$a} levels. Find an example in your work and discuss which descriptor fits it.';
$string['comparegapteacher'] = 'Gap of {$a} levels. Discuss the descriptors and ask for evidence before deciding on feedback.';
$string['comparelimitedstudent'] = 'When another perspective is available, compare it with your evidence.';
$string['comparelimitedteacher'] = 'A second perspective on this work is needed to discuss a difference.';
$string['comparemean'] = '{$a->mean} · Published reviews: {$a->count}';
$string['comparenotapplicable'] = 'Not applicable';
$string['comparepeers'] = 'Peer assessment of individual work';
$string['comparepending'] = 'Pending';
$string['comparescale'] = 'Levels run from 0 to 2. Peer cells show the arithmetic mean and count of published reviews. The gap is the highest minus the lowest available perspective on individual work. Team contributions have a separate focus.';
$string['compareteacher'] = 'Teacher assessment';
$string['comparetitle'] = 'Compare perspectives';
$string['confirmbrief'] = 'I confirm this brief is fictional, contains no personal data and may be sent to the site AI provider.';
$string['criterion'] = 'Criterion {$a}';
$string['criterioncount'] = 'Number of criteria';
$string['criterionname'] = 'Criterion name';
$string['deliverwork'] = 'Submit my work';
$string['designbrief'] = 'What will students produce and what should the rubric assess?';
$string['designlink'] = 'Design rubric with AI';
$string['discarddraft'] = 'Discard draft';
$string['doself'] = 'Complete my self-assessment';
$string['draftchanged'] = 'This draft has changed. Reload the page to continue.';
$string['draftinstructions'] = 'Complete one to six criteria, with three distinct descriptions per criterion. Leave unused rows blank.';
$string['draftlanguage'] = 'The provider mixed languages in the rubric. Review the brief and generate another draft.';
$string['draftsaved'] = 'Draft saved.';
$string['edithistory'] = 'A new version preserves all closed assessments.';
$string['editrubric'] = 'Edit rubric';
$string['evaluate'] = 'Teacher assessment';
$string['excerpthelp'] = 'Paste the reviewed passage here, without names. Only the assigned reviewer and authorised teachers can see it in this activity. Optional for live observations.';
$string['excerptlocked'] = 'This evidence is locked because the review has already been submitted.';
$string['excerpttoolong'] = 'Use up to 8000 characters.';
$string['generatedraft'] = 'Generate rubric with AI';
$string['gradecolumn'] = 'Gradebook column:';
$string['gradefailed'] = 'Moodle could not save the grade. Check the gradebook and try again.';
$string['gradeissued'] = 'Grade sent to the gradebook.';
$string['gradepreview'] = 'Teacher grade: {$a} / 100 (equal weight per criterion).';
$string['gradeprotected'] = 'Moodle could not accept this grade. Check grade locks, manual overrides and item settings.';
$string['gradespending'] = 'Grades awaiting issue in this round: {$a}';
$string['gradestale'] = 'Select the latest published teacher assessment for this participant.';
$string['history'] = 'Closed assessments';
$string['invalidassignment'] = 'Choose an accessible assignment in this course.';
$string['invalidbrief'] = 'Enter a brief of up to 1600 characters and choose one to six criteria.';
$string['invaliddraft'] = 'The provider did not return a usable rubric. Try again or enter criteria manually.';
$string['invalidevidence'] = 'Use non-empty UTF-8 plain text up to 64 KiB.';
$string['invalidlevels'] = 'Choose one valid level for every criterion.';
$string['invalidpeerdecision'] = 'Choose a reason to return or exclude a review.';
$string['invalidpeerpair'] = 'Choose two eligible peers. Contributions and separate groups require a shared group.';
$string['invalidpeerreview'] = 'This review is unavailable.';
$string['invalidrubric'] = 'Use distinct criterion names (up to 100 characters) and three distinct descriptions for each (up to 500 characters each).';
$string['invalidsubject'] = 'This student is unavailable in this activity.';
$string['invalidteam'] = 'This group is unavailable.';
$string['learnerpath'] = 'Review the task and rubric. Complete your self-assessment and any assigned peer reviews.';
$string['level'] = 'Level {$a}';
$string['linkedassignment'] = 'Linked assignment';
$string['linkedassignment_help'] = 'Choose the assignment where students read the instructions and submit their work. Assess perspectives here. Each activity keeps its own grade.';
$string['moderatenext'] = 'Moderate the submitted review';
$string['modulename'] = 'CD Assessment 360 AI';
$string['modulename_help'] = 'Use a shared rubric for self, peer and teacher assessment. Link a course assignment or assess a performance in class.';
$string['modulenameplural'] = 'CD Assessment 360 activities';
$string['nativedesigner'] = 'Edit the assignment rubric in Rubric AI';
$string['newround'] = 'Open next round';
$string['nextactions'] = 'Next steps';
$string['nopeerallocations'] = 'You have no peer allocations in this round.';
$string['norubric'] = 'The rubric has not been published.';
$string['openevaluations'] = 'Open student assessments';
$string['peeraction2'] = 'Publish peer assessment';
$string['peeraction3'] = 'Return for revision';
$string['peeraction4'] = 'Exclude peer assessment';
$string['peerallocations'] = 'Peer allocations';
$string['peerassigned'] = 'Peer review assigned.';
$string['peerchoosereason'] = 'Choose for return or exclusion';
$string['peercontribution'] = 'Individual contribution to the team';
$string['peerexcerpt'] = 'Reviewed work excerpt';
$string['peerexcluded'] = 'Peer assessment excluded';
$string['peerfocus'] = 'Peer assessment focus';
$string['peerindividual'] = 'Individual work';
$string['peermoderated'] = 'Decision recorded.';
$string['peerpublished'] = 'Peer assessment published';
$string['peerreason'] = 'Moderation reason';
$string['peerreasonconduct'] = 'Classroom assessment rules were not followed';
$string['peerreasoncriteria'] = 'Inconsistent use of rubric criteria';
$string['peerreasonevidence'] = 'Insufficient evidence for the selected levels';
$string['peerreceived'] = 'Peer assessments received';
$string['peerrecipient'] = 'Student assessed';
$string['peerreturned'] = 'Peer assessment returned';
$string['peerreviewchanged'] = 'The review has changed. Open it again to continue.';
$string['peerreviewdetail'] = 'Review details';
$string['peerreviewer'] = 'Student reviewing';
$string['peersubmit'] = 'Submit peer assessment';
$string['peersubmitted'] = 'Peer assessment submitted';
$string['pending'] = 'Awaiting provider response';
$string['pluginadministration'] = 'CD Assessment 360 administration';
$string['pluginname'] = 'CD Assessment 360 AI';
$string['preparerubric'] = 'Prepare the rubric';
$string['privacy:metadata:airun'] = 'AI requests and teacher review decisions.';
$string['privacy:metadata:airun:decisions'] = 'Teacher decisions, selected levels and decision times.';
$string['privacy:metadata:airun:proposal'] = 'Validated model suggestions, references and limitations.';
$string['privacy:metadata:core_ai'] = 'Moodle processes requests and records AI usage under the requesting account.';
$string['privacy:metadata:core_grades'] = 'The Moodle gradebook stores issued marks.';
$string['privacy:metadata:peer'] = 'Manual peer assignments.';
$string['privacy:metadata:peer:contribution'] = 'Whether the review assesses an individual contribution to a shared team.';
$string['privacy:metadata:peer:timecreated'] = 'When the peer was assigned.';
$string['privacy:metadata:peerevent'] = 'Peer submissions and decisions about them.';
$string['privacy:metadata:peerevent:actorid'] = 'The user who submitted or moderated the review.';
$string['privacy:metadata:peerevent:reason'] = 'The reason for returning or excluding an assessment.';
$string['privacy:metadata:peerevent:timecreated'] = 'When the submission or decision was recorded.';
$string['privacy:metadata:result'] = 'Closed teacher assessments and their authorship.';
$string['privacy:metadata:result:evaluatorid'] = 'The teacher who closed the assessment.';
$string['privacy:metadata:result:gradeissued'] = 'Time the grade was first sent to the gradebook.';
$string['privacy:metadata:result:gradeissuer'] = 'Teacher who sent the grade.';
$string['privacy:metadata:result:perspective'] = 'Whether it is a teacher assessment or a self-assessment.';
$string['privacy:metadata:result:selections'] = 'The teacher’s selected levels.';
$string['privacy:metadata:result:state'] = 'Whether the assessment is a draft, submitted or published.';
$string['privacy:metadata:result:subjectid'] = 'The student assessed.';
$string['privacy:metadata:result:timecreated'] = 'When the evaluation was closed.';
$string['privacy:metadata:team'] = 'Collective product assessments and evidence.';
$string['privacy:metadata:team:groupid'] = 'Team whose product was assessed.';
$string['publishedteacher'] = 'Published teacher assessment';
$string['publishpending'] = 'Assessments awaiting publication: {$a}';
$string['publishrubric'] = 'Publish rubric version';
$string['ready'] = 'AI proposal available for review';
$string['releaseresult'] = 'Publish teacher assessment';
$string['resultpublished'] = 'Teacher assessment published.';
$string['reviewdraft'] = 'AI draft. Review and edit the criteria below, then publish the rubric when it is ready.';
$string['reviewnext'] = 'Review the assigned work';
$string['roundlabel'] = 'Round {$a}';
$string['roundnotice'] = 'Opening a new round starts reassessment for the whole activity using the same criteria. Earlier assessments stay in the history.';
$string['rubricchanged'] = 'The rubric version changed. Reload the activity and review the current rubric.';
$string['rubricsaved'] = 'Rubric version saved.';
$string['savedraft'] = 'Save draft';
$string['selfassessment'] = 'Self-assessment';
$string['selfinstructions'] = 'Save a draft to continue later, or select every level and submit to close your self-assessment.';
$string['selfsubmitted'] = 'Self-assessment submitted';
$string['sendgrade'] = 'Send grade to the gradebook';
$string['standalone'] = 'Independent activity';
$string['studentlanding'] = 'Your teacher manages assessment in this activity.';
$string['submitself'] = 'Submit self-assessment';
$string['teacherpath'] = 'Prepare the rubric, collect self and peer assessments, then review the evidence and publish the teacher grade.';
$string['teamassess'] = 'Assess team product';
$string['teamdownload'] = 'Download reviewed evidence';
$string['teamempty'] = 'There are no team products to display.';
$string['teamevidence'] = 'Reviewed evidence (.txt)';
$string['teamproducts'] = 'Team products';
$string['teampublish'] = 'Publish team result';
$string['teampublished'] = 'Team result published';
$string['teamreviewed'] = 'I have checked the text and removed names and other identifying details.';
$string['versionlabel'] = 'Rubric version {$a}';
$string['viewassessment'] = 'Open assessment';
$string['workspace'] = 'Assessment workspace';
