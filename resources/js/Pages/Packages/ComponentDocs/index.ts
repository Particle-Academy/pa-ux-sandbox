import type { ComponentDoc } from "./types";
import { accordionDoc } from "./Accordion";
import { accordionPanelDoc } from "./AccordionPanel";
import { actionDoc } from "./Action";
import { buttonDoc } from "./Button";
import { agentCursorDoc } from "./AgentCursor";
import { agentPanelDoc } from "./AgentPanel";
import { artBoardDoc } from "./ArtBoard";
import { artPieceDoc } from "./ArtPiece";
import { artBoardSectionDoc } from "./ArtBoardSection";
import { artBoardNoteDoc } from "./ArtBoardNote";
import { autocompleteDoc } from "./Autocomplete";
import { avatarDoc } from "./Avatar";
import { badgeDoc } from "./Badge";
import { sectionDoc } from "./Section";
import { indexListDoc } from "./IndexList";
import { virtualListDoc } from "./VirtualList";
import { activityLightDoc } from "./ActivityLight";
import { qrCodeDoc } from "./QrCode";
import { codeBlockDoc } from "./CodeBlock";
import { codeViewDoc } from "./CodeView";
import { stickyNoteDoc } from "./StickyNote";
import { timeGridDoc } from "./TimeGrid";
import { jsonEditorDoc } from "./JsonEditor";
import { audioViewerDoc } from "./AudioViewer";
import { imageViewerDoc } from "./ImageViewer";
import { videoViewerDoc } from "./VideoViewer";
import { pdfViewerDoc } from "./PdfViewer";
import { mediaViewerDoc } from "./MediaViewer";
import { eyebrowDoc } from "./Eyebrow";
import { kbdDoc } from "./Kbd";
import { hotkeyCaptureDoc } from "./HotkeyCapture";
import { contentReactionDoc } from "./ContentReaction";
import { imagePillDoc } from "./ImagePill";
import { skipLinkDoc } from "./SkipLink";
import { notificationBellDoc } from "./NotificationBell";
import { notificationInboxDoc } from "./NotificationInbox";
import { pullQuoteDoc } from "./PullQuote";
import { statDoc } from "./Stat";
import { statListDoc } from "./StatList";
import { marqueeDoc } from "./Marquee";
import { brandDoc } from "./Brand";
import { breadcrumbsDoc } from "./Breadcrumbs";
import { calendarDoc } from "./Calendar";
import { calloutDoc } from "./Callout";
import { cardDoc } from "./Card";
import { fauxClientDoc } from "./FauxClient";
import { carouselDoc } from "./Carousel";
import { chartDoc } from "./Chart";
import { chatDrawerDoc } from "./ChatDrawer";
import { chatThreadDoc } from "./ChatThread";
import { codeEditorDoc } from "./CodeEditor";
import { colorPickerDoc } from "./ColorPicker";
import { commandDoc } from "./Command";
import { composerDoc } from "./Composer";
import { containerDoc } from "./Container";
import { contentRendererDoc } from "./ContentRenderer";
import { contextMenuDoc } from "./ContextMenu";
import { createEmptyWorkbookDoc } from "./CreateEmptyWorkbook";
import { drawerDoc } from "./Drawer";
import { dropdownDoc } from "./Dropdown";
import { echart3dDoc } from "./EChart3D";
import { echartDoc } from "./EChart";
import { echartGraphicDoc } from "./EChartGraphic";
import { editorDoc } from "./Editor";
import { emojiDoc } from "./Emoji";
import { emojiSelectDoc } from "./EmojiSelect";
import { fancy3dCanvasDoc } from "./Fancy3DCanvas";
import { fancy3dCard3DDoc } from "./Fancy3DCard3D";
import { fancy3dMonitorDoc } from "./Fancy3DMonitor";
import { fancy3dStageDoc } from "./Fancy3DStage";
import { fancy3dThreeStageDoc } from "./Fancy3DThreeStage";
import { fancy3dThreeMonitorDoc } from "./Fancy3DThreeMonitor";
import { fancy3dThreeCard3DDoc } from "./Fancy3DThreeCard3D";
import { fancyGraphViewDoc } from "./FancyGraphView";
import { fancyGraphView3DDoc } from "./FancyGraphView3D";
import { deckEditorDoc } from "./DeckEditor";
import { fancySlidesSlideDoc } from "./FancySlidesSlide";
import { fancySlidesTextElementDoc } from "./FancySlidesTextElement";
import { fancySlidesImageElementDoc } from "./FancySlidesImageElement";
import { fancySlidesShapeElementDoc } from "./FancySlidesShapeElement";
import { presenterViewDoc } from "./PresenterView";
import { slideViewerDoc } from "./SlideViewer";
import { fancyAppRootDoc } from "./FancyAppRoot";
import { appUpdateStackDoc } from "./AppUpdateStack";
import { whatsNewDoc } from "./WhatsNew";
import { fancyMapDoc } from "./FancyMap";
import { fileBrowserDoc } from "./FileBrowser";
import { fileUploadDoc } from "./FileUpload";
import { fullScreenDoc } from "./FullScreen";
import { flowEditorDoc } from "./FlowEditor";
import { gridDoc } from "./Grid";
import { headingDoc } from "./Heading";
import { holySheetAgentDoc } from "./HolySheetAgent";
import { iconDoc } from "./Icon";
import { inputTagDoc } from "./InputTag";
import {
    checkboxDoc,
    checkboxGroupDoc,
    datePickerDoc,
    fieldDoc,
    inputDoc,
    multiSwitchDoc,
    radioGroupDoc,
    selectDoc,
    sliderDoc,
    switchDoc,
    textareaDoc,
} from "./Inputs";
import { kanbanDoc } from "./Kanban";
import { magicWandDoc } from "./MagicWand";
import { menuDoc } from "./Menu";
import { microMcpServerDoc } from "./MicroMcpServer";
import { mobileMenuDoc } from "./MobileMenu";
import { modalDoc } from "./Modal";
import { moodMeterDoc } from "./MoodMeter";
import { navbarDoc } from "./Navbar";
import { otpInputDoc } from "./OtpInput";
import { numberFieldDoc } from "./NumberField";
import { phoneInputDoc } from "./PhoneInput";
import { paginationDoc } from "./Pagination";
import { pastePillsDoc } from "./PastePills";
import { pillboxDoc } from "./Pillbox";
import { popoverDoc } from "./Popover";
import { portalDoc } from "./Portal";
import { profileDoc } from "./Profile";
import { progressDoc } from "./Progress";
import { resizablePanelsDoc } from "./ResizablePanels";
import { reorderableGridDoc } from "./ReorderableGrid";
import { promptInputDoc } from "./PromptInput";
import { pwaDoc } from "./Pwa";
import { reasonTagDoc } from "./ReasonTag";
import { screenDoc } from "./Screen";
import { screenSystemDoc } from "./ScreenSystem";
import { separatorDoc } from "./Separator";
import { shareControlsDoc } from "./ShareControls";
import { sharedWhiteboardDoc } from "./SharedWhiteboard";
import { sheetWorkbookDoc } from "./SheetWorkbook";
import { sidebarDoc } from "./Sidebar";
import { skeletonDoc } from "./Skeleton";
import { setupWizardDoc } from "./SetupWizard";
import { streamingAudioDoc } from "./StreamingAudio";
import { channelPlayerDoc } from "./ChannelPlayer";
import { channelGuideDoc } from "./ChannelGuide";
import { playlistDoc } from "./Playlist";
import { mediaQueueDoc } from "./MediaQueue";
import { trackItemDoc } from "./TrackItem";
import { nowPlayingDoc } from "./NowPlaying";
import { liveBadgeDoc } from "./LiveBadge";
import { mediaEmbedDoc } from "./MediaEmbed";
import { stepperDoc } from "./Stepper";
import { tableDoc } from "./Table";
import { tabsDoc } from "./Tabs";
import { textDoc } from "./Text";
import { timePickerDoc } from "./TimePicker";
import { timelineDoc } from "./Timeline";
import { toastDoc } from "./Toast";
import { tooltipDoc } from "./Tooltip";
import { treeNavDoc } from "./TreeNav";
import { useFancyFormDoc } from "./UseFancyForm";
import { useFlowRunDoc } from "./UseFlowRun";
import { useFlowStateDoc } from "./UseFlowState";
import { whiteboardBoardDoc } from "./WhiteboardBoard";
import { whiteboardConnectorDoc } from "./WhiteboardConnector";
import { whiteboardCursorLayerDoc } from "./WhiteboardCursorLayer";
import { whiteboardDrawingDoc } from "./WhiteboardDrawing";
import { whiteboardShapeDoc } from "./WhiteboardShape";
import { whiteboardStickyNoteDoc } from "./WhiteboardStickyNote";

/**
 * Per-component documentation registry. When a `pkg/slug` is in here,
 * the component detail page swaps in two extra tabs: Examples (gallery
 * of named demos) and Props (typed table). Components without an entry
 * keep the existing Preview / Install / Source / Dependencies surface.
 *
 * Roll out incrementally — adding an entry here lights up the docs tabs
 * for that component automatically.
 */
/**
 * Exported so a test can walk every entry. `componentDoc()` selects its
 * examples by FILTERING on display name, so a name that matches nothing yields
 * an empty Examples tab with no error anywhere — see
 * `tests/js/component-docs-examples-resolve.test.ts`.
 */
export const DOCS: Record<string, ComponentDoc> = {
    // react-fancy
    "react-fancy/accordion": accordionDoc,
    "react-fancy/accordion-panel": accordionPanelDoc,
    "react-fancy/button": buttonDoc,
    "react-fancy/action": actionDoc,
    "react-fancy/autocomplete": autocompleteDoc,
    "react-fancy/avatar": avatarDoc,
    "react-fancy/badge": badgeDoc,
    "react-fancy/brand": brandDoc,
    "react-fancy/breadcrumbs": breadcrumbsDoc,
    "react-fancy/calendar": calendarDoc,
    "react-fancy/callout": calloutDoc,
    "react-fancy/card": cardDoc,
    "react-fancy/container": containerDoc,
    "react-fancy/grid": gridDoc,
    "react-fancy/section": sectionDoc,
    "react-fancy/index-list": indexListDoc,
    "react-fancy/virtual-list": virtualListDoc,
    "react-fancy/activity-light": activityLightDoc,
    "react-fancy/qr-code": qrCodeDoc,
    "react-fancy/code-block": codeBlockDoc,
    "react-fancy/code-view": codeViewDoc,
    "react-fancy/sticky-note": stickyNoteDoc,
    "react-fancy/time-grid": timeGridDoc,
    "react-fancy/json-editor": jsonEditorDoc,
    "react-fancy/audio-viewer": audioViewerDoc,
    "react-fancy/image-viewer": imageViewerDoc,
    "react-fancy/video-viewer": videoViewerDoc,
    "react-fancy/pdf-viewer": pdfViewerDoc,
    "react-fancy/media-viewer": mediaViewerDoc,
    "react-fancy/eyebrow": eyebrowDoc,
    "react-fancy/kbd": kbdDoc,
    "react-fancy/hotkey-capture": hotkeyCaptureDoc,
    "react-fancy/content-reaction": contentReactionDoc,
    "react-fancy/image-pill": imagePillDoc,
    "react-fancy/skip-link": skipLinkDoc,
    "react-fancy/notification-bell": notificationBellDoc,
    "react-fancy/notification-inbox": notificationInboxDoc,
    "react-fancy/pull-quote": pullQuoteDoc,
    "react-fancy/stat": statDoc,
    "react-fancy/stat-list": statListDoc,
    "react-fancy/marquee": marqueeDoc,
    "react-fancy/faux-client": fauxClientDoc,
    "react-fancy/carousel": carouselDoc,
    "react-fancy/chart": chartDoc,
    "react-fancy/chat-drawer": chatDrawerDoc,
    "react-fancy/chat-thread": chatThreadDoc,
    "react-fancy/color-picker": colorPickerDoc,
    "react-fancy/command": commandDoc,
    "react-fancy/composer": composerDoc,
    "react-fancy/content-renderer": contentRendererDoc,
    "react-fancy/context-menu": contextMenuDoc,
    "react-fancy/drawer": drawerDoc,
    "react-fancy/dropdown": dropdownDoc,
    "react-fancy/editor": editorDoc,
    "react-fancy/emoji": emojiDoc,
    "react-fancy/emoji-select": emojiSelectDoc,
    "react-fancy/file-browser": fileBrowserDoc,
    "react-fancy/file-upload": fileUploadDoc,
    "react-fancy/full-screen": fullScreenDoc,
    "react-fancy/heading": headingDoc,
    "react-fancy/icon": iconDoc,
    "react-fancy/input-tag": inputTagDoc,
    "react-fancy/field": fieldDoc,
    "react-fancy/input": inputDoc,
    "react-fancy/textarea": textareaDoc,
    "react-fancy/select": selectDoc,
    "react-fancy/checkbox": checkboxDoc,
    "react-fancy/checkbox-group": checkboxGroupDoc,
    "react-fancy/radio-group": radioGroupDoc,
    "react-fancy/switch": switchDoc,
    "react-fancy/slider": sliderDoc,
    "react-fancy/multi-switch": multiSwitchDoc,
    "react-fancy/date-picker": datePickerDoc,
    "react-fancy/kanban": kanbanDoc,
    "react-fancy/magic-wand": magicWandDoc,
    "react-fancy/menu": menuDoc,
    "react-fancy/mobile-menu": mobileMenuDoc,
    "react-fancy/modal": modalDoc,
    "react-fancy/mood-meter": moodMeterDoc,
    "react-fancy/navbar": navbarDoc,
    "react-fancy/number-field": numberFieldDoc,
    "react-fancy/otp-input": otpInputDoc,
    "react-fancy/phone-input": phoneInputDoc,
    "react-fancy/pagination": paginationDoc,
    "react-fancy/paste-pills": pastePillsDoc,
    "react-fancy/pillbox": pillboxDoc,
    "react-fancy/popover": popoverDoc,
    "react-fancy/portal": portalDoc,
    "react-fancy/profile": profileDoc,
    "react-fancy/progress": progressDoc,
    "react-fancy/resizable-panels": resizablePanelsDoc,
    "react-fancy/reorderable-grid": reorderableGridDoc,
    "react-fancy/prompt-input": promptInputDoc,
    "react-fancy/reason-tag": reasonTagDoc,
    "react-fancy/separator": separatorDoc,
    "react-fancy/sidebar": sidebarDoc,
    "react-fancy/skeleton": skeletonDoc,
    "react-fancy/setup-wizard": setupWizardDoc,
    "react-fancy/streaming-audio": streamingAudioDoc,
    // Channels (react-fancy 6.26.0)
    "react-fancy/channel-player": channelPlayerDoc,
    "react-fancy/channel-guide": channelGuideDoc,
    "react-fancy/playlist": playlistDoc,
    "react-fancy/media-queue": mediaQueueDoc,
    "react-fancy/track-item": trackItemDoc,
    "react-fancy/now-playing": nowPlayingDoc,
    "react-fancy/live-badge": liveBadgeDoc,
    "react-fancy/media-embed": mediaEmbedDoc,
    "react-fancy/stepper": stepperDoc,
    "react-fancy/table": tableDoc,
    "react-fancy/tabs": tabsDoc,
    "react-fancy/text": textDoc,
    "react-fancy/time-picker": timePickerDoc,
    "react-fancy/timeline": timelineDoc,
    "react-fancy/toast": toastDoc,
    "react-fancy/tooltip": tooltipDoc,
    "react-fancy/tree-nav": treeNavDoc,

    // fancy-whiteboard
    "fancy-whiteboard/board": whiteboardBoardDoc,
    "fancy-whiteboard/sticky-note": whiteboardStickyNoteDoc,
    "fancy-whiteboard/cursor-layer": whiteboardCursorLayerDoc,
    "fancy-whiteboard/connector": whiteboardConnectorDoc,
    "fancy-whiteboard/shape": whiteboardShapeDoc,
    "fancy-whiteboard/drawing": whiteboardDrawingDoc,

    // fancy-artboard
    "fancy-artboard/artboard": artBoardDoc,
    "fancy-artboard/art-piece": artPieceDoc,
    "fancy-artboard/artboard-section": artBoardSectionDoc,
    "fancy-artboard/artboard-note": artBoardNoteDoc,

    // fancy-flow
    "fancy-flow/flow-editor": flowEditorDoc,
    "fancy-flow/use-flow-state": useFlowStateDoc,
    "fancy-flow/use-flow-run": useFlowRunDoc,

    // fancy-sheets
    "fancy-sheets/sheet-workbook": sheetWorkbookDoc,
    "fancy-sheets/create-empty-workbook": createEmptyWorkbookDoc,

    // fancy-map
    "fancy-map/map": fancyMapDoc,

    // fancy-code
    "fancy-code/code-editor": codeEditorDoc,

    // fancy-echarts
    "fancy-echarts/echart": echartDoc,
    "fancy-echarts/echart-3d": echart3dDoc,
    "fancy-echarts/echart-graphic": echartGraphicDoc,

    // fancy-slides
    "fancy-slides/slide": fancySlidesSlideDoc,
    "fancy-slides/slide-viewer": slideViewerDoc,
    "fancy-slides/presenter-view": presenterViewDoc,
    "fancy-slides/deck-editor": deckEditorDoc,
    "fancy-slides/text-element": fancySlidesTextElementDoc,
    "fancy-slides/image-element": fancySlidesImageElementDoc,
    "fancy-slides/shape-element": fancySlidesShapeElementDoc,

    // fancy-screens
    "fancy-screens/screen-system": screenSystemDoc,
    "fancy-screens/screen": screenDoc,

    // fancy-3d
    "fancy-3d/canvas": fancy3dCanvasDoc,
    "fancy-3d-babylon/stage": fancy3dStageDoc,
    "fancy-3d-babylon/monitor": fancy3dMonitorDoc,
    "fancy-3d-babylon/card-3d": fancy3dCard3DDoc,

    // fancy-3d-three
    "fancy-3d-three/stage": fancy3dThreeStageDoc,
    "fancy-3d-three/monitor": fancy3dThreeMonitorDoc,
    "fancy-3d-three/card-3d": fancy3dThreeCard3DDoc,
    // fancy-graph
    "fancy-graph/graph-view": fancyGraphViewDoc,
    "fancy-graph/graph-view-3d": fancyGraphView3DDoc,

    // agent-integrations
    "agent-integrations/micro-mcp-server": microMcpServerDoc,
    "agent-integrations/agent-panel": agentPanelDoc,
    "agent-integrations/agent-cursor": agentCursorDoc,
    "agent-integrations/shared-whiteboard": sharedWhiteboardDoc,
    "agent-integrations/share-controls": shareControlsDoc,

    // fancy-pwa (contained, SW-free demo — see Pwa.tsx)
    "fancy-pwa/pwa": pwaDoc,

    // holy-sheet
    "holy-sheet/agent": holySheetAgentDoc,

    // fancy-inertia
    "fancy-inertia/fancy-app-root": fancyAppRootDoc,
    "fancy-inertia/use-fancy-form": useFancyFormDoc,
    "fancy-inertia/app-update-stack": appUpdateStackDoc,

    // fancy-whats-new
    "fancy-whats-new/whats-new": whatsNewDoc,
};

export function getComponentDoc(pkg: string, slug: string): ComponentDoc | null {
    return DOCS[`${pkg}/${slug}`] ?? null;
}

export type { ComponentDoc, ComponentDocExample, ComponentDocProp } from "./types";
