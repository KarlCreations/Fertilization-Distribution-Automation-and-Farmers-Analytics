import { Head, Link, router, useForm } from '@inertiajs/react';
import { Camera, CheckCircle2, Clock3, LogIn, LogOut, RotateCcw } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

type Props = {
    employee: { name: string; code: string };
    date: string;
    dashboardUrl: string;
    clockIn: string | null;
    clockOut: string | null;
    sessionNumber: number;
    hasClockIn: boolean;
    hasClockOut: boolean;
    hasShift: boolean;
    onLeave: boolean;
    hasPhoto: boolean;
};

export default function EmployeeAttendanceCheckIn({
    employee,
    date,
    dashboardUrl,
    clockIn,
    clockOut,
    sessionNumber,
    hasClockIn,
    hasClockOut,
    hasShift,
    onLeave,
    hasPhoto,
}: Props) {
    const videoRef = useRef<HTMLVideoElement>(null);
    const streamRef = useRef<MediaStream | null>(null);
    const [cameraError, setCameraError] = useState('');
    const [clockError, setClockError] = useState('');
    const [clockProcessing, setClockProcessing] = useState(false);
    const [cameraReady, setCameraReady] = useState(false);
    const [preview, setPreview] = useState('');
    const { data, setData, post, processing, errors } = useForm<{ photo: File | null }>({ photo: null });

    useEffect(() => () => streamRef.current?.getTracks().forEach((track) => track.stop()), []);

    async function startCamera() {
        setCameraError('');

        try {
            streamRef.current?.getTracks().forEach((track) => track.stop());
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            streamRef.current = stream;

            if (videoRef.current) {
                videoRef.current.srcObject = stream;
                videoRef.current.onloadedmetadata = () => setCameraReady(true);
            }
        } catch {
            setCameraReady(false);
            setCameraError('Camera access is unavailable. Allow camera permission or use the upload option below.');
        }
    }

    function capture() {
        const video = videoRef.current;

        if (!video || video.videoWidth === 0) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d')?.drawImage(video, 0, 0);
        canvas.toBlob((blob) => {
            if (!blob) {
                return;
            }

            const file = new File([blob], 'attendance.jpg', { type: 'image/jpeg' });
            setData('photo', file);
            setPreview(URL.createObjectURL(file));
            streamRef.current?.getTracks().forEach((track) => track.stop());
        }, 'image/jpeg', 0.9);
    }

    function submit(event: React.FormEvent) {
        event.preventDefault();
        post(route('employee.attendance.store'), { forceFormData: true });
    }

    function submitClock(action: 'clock_in' | 'clock_out') {
        setClockError('');
        setClockProcessing(true);
        router.post(route('employee.attendance.clock'), { action }, {
            preserveScroll: true,
            onError: (validationErrors) => setClockError(validationErrors.action ?? 'Attendance could not be recorded.'),
            onFinish: () => setClockProcessing(false),
        });
    }

    const canAddPhoto = hasShift && !onLeave && !hasPhoto;
    const canClockIn = hasShift && !onLeave && (!hasClockIn || hasClockOut);
    const canClockOut = hasClockIn && !hasClockOut;

    return (
        <>
            <Head title="My attendance" />
            <main className="flex min-h-screen items-center justify-center bg-[#f6f8fb] p-4 text-[#101828]">
                <section className="w-full max-w-xl rounded-xl border border-[#eaecf0] bg-white p-6 shadow-sm sm:p-8">
                    <div className="flex items-start justify-between gap-4">
                        <div>
                            <p className="text-sm font-semibold text-[#175cd3]">My attendance</p>
                            <h1 className="mt-2 text-2xl font-semibold">Today, {employee.name}</h1>
                        </div>
                        <Link href={dashboardUrl} className="shrink-0 rounded-md border border-[#d0d5dd] px-3 py-2 text-xs font-semibold text-[#344054] hover:bg-[#f9fafb]">
                            Dashboard
                        </Link>
                    </div>

                    <p className="mt-2 text-sm leading-6 text-[#667085]">
                        Your first login on a scheduled workday records your clock-in automatically. Clock out before starting another attendance session. Adding a photo is optional.
                    </p>

                    <div className="mt-5 flex flex-wrap gap-3 text-xs text-[#475467]">
                        <span className="rounded-full bg-[#f2f4f7] px-3 py-1.5">Employee {employee.code}</span>
                        <span className="rounded-full bg-[#f2f4f7] px-3 py-1.5">{date}</span>
                        {onLeave ? (
                            <span className="rounded-full bg-[#eff4ff] px-3 py-1.5 text-[#175cd3]">Approved leave today</span>
                        ) : hasShift ? (
                            <span className="flex items-center gap-1 rounded-full bg-[#ecfdf3] px-3 py-1.5 text-[#067647]">
                                <Clock3 className="size-3.5" />
                                {hasClockIn
                                    ? `Session ${sessionNumber} · in ${clockIn}${hasClockOut ? ` · out ${clockOut}` : ''}`
                                    : 'Shift scheduled; login will record attendance'}
                            </span>
                        ) : (
                            <span className="rounded-full bg-[#f2f4f7] px-3 py-1.5">No shift scheduled</span>
                        )}
                        {hasClockIn && (
                            <span className={`rounded-full px-3 py-1.5 ${hasPhoto || preview ? 'bg-[#ecfdf3] text-[#067647]' : 'bg-[#fffaeb] text-[#b54708]'}`}>
                                {hasPhoto || preview ? 'Photo on file' : 'No photo · flagged to HR'}
                            </span>
                        )}
                    </div>

                    {(canClockIn || canClockOut) && (
                        <div className="mt-6">
                            {canClockOut ? (
                                <button
                                    type="button"
                                    onClick={() => submitClock('clock_out')}
                                    disabled={clockProcessing}
                                    className="flex h-10 w-full items-center justify-center gap-2 rounded-md bg-[#b42318] px-4 text-sm font-semibold text-white disabled:cursor-wait disabled:opacity-50"
                                >
                                    <LogOut className="size-4" /> {clockProcessing ? 'Recording…' : 'Clock out'}
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => submitClock('clock_in')}
                                    disabled={clockProcessing}
                                    className="flex h-10 w-full items-center justify-center gap-2 rounded-md bg-[#067647] px-4 text-sm font-semibold text-white disabled:cursor-wait disabled:opacity-50"
                                >
                                    <LogIn className="size-4" /> {clockProcessing ? 'Recording…' : hasClockOut ? 'Clock in again' : 'Clock in'}
                                </button>
                            )}
                            {clockError && <p role="alert" className="mt-3 text-sm text-[#b42318]">{clockError}</p>}
                        </div>
                    )}

                    {canAddPhoto && (
                        <form onSubmit={submit} className="mt-6">
                            <div className="overflow-hidden rounded-lg bg-[#101828]">
                                {preview ? (
                                    <img src={preview} alt="Attendance photo preview" className="aspect-video w-full object-cover" />
                                ) : (
                                    <video ref={videoRef} autoPlay playsInline muted className="aspect-video w-full object-cover" />
                                )}
                            </div>
                            <label className="mt-3 block text-xs font-medium text-[#475467]">
                                Or choose a photo from your device
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(event) => {
                                        const file = event.target.files?.[0] ?? null;
                                        setData('photo', file);
                                        setPreview(file ? URL.createObjectURL(file) : '');
                                    }}
                                    className="mt-1 block w-full text-xs file:mr-3 file:rounded-md file:border-0 file:bg-[#eff4ff] file:px-3 file:py-2 file:font-semibold file:text-[#175cd3]"
                                />
                            </label>
                            <div className="mt-3 flex flex-wrap gap-2">
                                {preview ? (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setData('photo', null);
                                            setPreview('');
                                            setCameraReady(false);
                                            void startCamera();
                                        }}
                                        className="flex h-10 items-center gap-2 rounded-md border border-[#d0d5dd] px-3 text-sm font-medium"
                                    >
                                        <RotateCcw className="size-4" /> Retake
                                    </button>
                                ) : (
                                    <>
                                        <button type="button" onClick={() => void startCamera()} className="flex h-10 items-center gap-2 rounded-md border border-[#d0d5dd] px-3 text-sm font-medium">
                                            <Camera className="size-4" /> Open camera
                                        </button>
                                        <button type="button" onClick={capture} disabled={!cameraReady} className="flex h-10 items-center gap-2 rounded-md bg-[#175cd3] px-4 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">
                                            <Camera className="size-4" /> Take photo
                                        </button>
                                    </>
                                )}
                                {preview && (
                                    <button type="submit" disabled={processing || !data.photo} className="flex h-10 flex-1 items-center justify-center gap-2 rounded-md bg-[#067647] px-4 text-sm font-semibold text-white disabled:opacity-50">
                                        <CheckCircle2 className="size-4" /> {processing ? 'Saving…' : 'Save attendance photo'}
                                    </button>
                                )}
                            </div>
                            {cameraError && <p role="alert" className="mt-3 text-sm text-[#b42318]">{cameraError}</p>}
                            {errors.photo && <p role="alert" className="mt-3 text-sm text-[#b42318]">{errors.photo}</p>}
                        </form>
                    )}

                    {hasPhoto && <p className="mt-6 rounded-md bg-[#ecfdf3] p-3 text-sm text-[#067647]">Your attendance photo is saved for this session.</p>}
                    {!hasShift && !onLeave && <p className="mt-6 rounded-md bg-[#f9fafb] p-3 text-sm text-[#475467]">There is no shift scheduled for you today. Your attendance will not be marked present.</p>}
                    <p className="mt-5 text-xs leading-5 text-[#667085]">Photos are private and visible only to you and HR. Skipping the photo does not affect your attendance status.</p>
                </section>
            </main>
        </>
    );
}
